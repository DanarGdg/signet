<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

/**
 * Ticket 02: Penyaringan Jenis Dokumen & Penyederhanaan Formulir Buat Tiket Dosen
 */
class DosenMintaSuratFormSimplificationAndFilterTest {
    private PDO $db;
    private array $createdDocTypeIds = [];
    private array $createdTicketIds = [];
    private array $createdLecturers = [];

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
            'testCreateFormRendersOnlyScopedActivePejabatTypesAndSimplifiesFields',
            'testStoreAcceptsValidPejabatAndLainnyaWithOptionalRecipientAndStoresNullForRemovedFields',
            'testStoreRejectsOutOfScopeNonPejabatInactiveHiddenAndInvalidFields',
            'testReapplyWorksWithoutActivityDateAndSignerRoleForPejabatAndLainnya',
            'testNonAjaxValidationRedirectPreservesOldInputInRenderedCreateHtml',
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
    }

    private function tearDown(): void {
        $userIds = array_map(static fn(array $l): int => $l['user_id'], $this->createdLecturers);
        TestDbCleanup::runInMaintenance($this->db, function (PDO $pdo) use ($userIds): void {
            $ticketIds = $this->createdTicketIds;
            if ($userIds !== []) {
                $uPh = implode(',', array_fill(0, count($userIds), '?'));
                $stmtU = $pdo->prepare("SELECT id FROM permintaan_dosen WHERE requester_id IN ({$uPh})");
                $stmtU->execute($userIds);
                $ticketIds = array_merge($ticketIds, array_map('intval', $stmtU->fetchAll(PDO::FETCH_COLUMN)));
            }
            if ($this->createdDocTypeIds !== []) {
                $dtPh = implode(',', array_fill(0, count($this->createdDocTypeIds), '?'));
                $stmtDt = $pdo->prepare("SELECT id FROM permintaan_dosen WHERE document_type_id IN ({$dtPh})");
                $stmtDt->execute($this->createdDocTypeIds);
                $ticketIds = array_merge($ticketIds, array_map('intval', $stmtDt->fetchAll(PDO::FETCH_COLUMN)));
            }
            $ticketIds = array_values(array_unique(array_filter($ticketIds, static fn(int $id): bool => $id > 0)));
            if ($ticketIds !== []) {
                $tPh = implode(',', array_fill(0, count($ticketIds), '?'));
                $pdo->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$tPh})")->execute($ticketIds);
                $pdo->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$tPh})")->execute($ticketIds);
            }
            if ($userIds !== []) {
                $uPh = implode(',', array_fill(0, count($userIds), '?'));
                $pdo->prepare("DELETE FROM audit_logs WHERE user_id IN ({$uPh})")->execute($userIds);
            }
            $pdo->exec("DELETE FROM notifications WHERE message LIKE '%PMT-%' AND title = 'Permintaan Surat Baru dari Dosen' AND created_at >= NOW() - INTERVAL '5 minutes'");

            if ($this->createdDocTypeIds !== []) {
                $dtPh = implode(',', array_fill(0, count($this->createdDocTypeIds), '?'));
                $pdo->prepare("DELETE FROM document_types WHERE id IN ({$dtPh})")->execute($this->createdDocTypeIds);
            }
            foreach ($this->createdLecturers as $fixture) {
                $pdo->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM lecturers WHERE id = ?')->execute([$fixture['lecturer_id']]);
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$fixture['user_id']]);
            }
        });
        $this->createdTicketIds = [];
        $this->createdDocTypeIds = [];
        $this->createdLecturers = [];
    }

    public function testCreateFormRendersOnlyScopedActivePejabatTypesAndSimplifiesFields(): void {
        $dosen = $this->createMultiJurusanLecturerFixture(1, [101]);
        $jtikProdiId = (int) $this->db->query("SELECT id FROM academic_units WHERE parent_id = 1 AND type = 'prodi' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assertTrue($jtikProdiId > 0, 'Harus ada prodi aktif di bawah JTIK.');

        $tag = bin2hex(random_bytes(3));
        $dtJtikPejabat = $this->insertDocType("Uji Pejabat JTIK {$tag}", "UJI-JTIK-{$tag}", 'pejabat', 'jurusan', 1, 1);
        $dtJtikProdiPejabat = $this->insertDocType("Uji Pejabat Prodi JTIK {$tag}", "UJI-PRODI-{$tag}", 'pejabat', 'prodi', $jtikProdiId, 1);
        $dtGlobalPejabat = $this->insertDocType("Uji Pejabat Global {$tag}", "UJI-GLOB-{$tag}", 'pejabat', 'jurusan', null, 1);
        $dtJtmPejabat = $this->insertDocType("Uji Pejabat JTM {$tag}", "UJI-JTM-{$tag}", 'pejabat', 'jurusan', 101, 1);
        $dtLangsungDosen = $this->insertDocType("Uji Langsung Dosen {$tag}", "UJI-LD-{$tag}", 'langsung_dosen', 'dosen', 1, 1);
        $dtMandiri = $this->insertDocType("Uji Tanda Tangan Mandiri {$tag}", "UJI-TTM-{$tag}", 'tanda_tangan_mandiri', 'none', 1, 1);
        $dtInactive = $this->insertDocType("Uji Nonaktif Pejabat {$tag}", "UJI-INACT-{$tag}", 'pejabat', 'jurusan', 1, 0);

        $uid = $dosen['user_id'];
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_create_');

        $this->assertSame(0, $res['code'], 'MintaSuratController::create harus keluar bersih: ' . $res['stderr']);
        $html = $res['stdout'];
        $this->assertTrue(str_contains($html, 'id="select-jenis-surat"'), 'HTML harus memuat dropdown #select-jenis-surat.');

        // Ekstrak isi <select ... id="select-jenis-surat">...</select>
        if (!preg_match('/<select[^>]*id="select-jenis-surat"[^>]*>(.*?)<\/select>/s', $html, $m)) {
            throw new RuntimeException('Gagal mengekstrak elemen #select-jenis-surat dari HTML.');
        }
        $selectInner = $m[1];

        // Harus memuat pejabat aktif di scope JTIK + Prodi JTIK + Global tanpa slug kategori
        $this->assertTrue(str_contains($selectInner, "value=\"{$dtJtikPejabat}\""), 'Dropdown harus memuat jenis pejabat aktif milik JTIK.');
        $this->assertTrue(str_contains($selectInner, "value=\"{$dtJtikProdiPejabat}\""), 'Dropdown harus memuat jenis pejabat aktif milik Prodi di bawah JTIK.');
        $this->assertTrue(str_contains($selectInner, "value=\"{$dtGlobalPejabat}\""), 'Dropdown harus memuat jenis pejabat aktif global (NULL).');
        $this->assertTrue(str_contains($selectInner, "Uji Pejabat JTIK {$tag}"), 'Nama jenis pejabat harus tampil.');
        $this->assertFalse(str_contains($selectInner, '(Pejabat)'), 'Dropdown tidak boleh menampilkan slug kategori (Pejabat).');
        $this->assertFalse(str_contains($selectInner, '(pejabat)'), 'Dropdown tidak boleh menampilkan slug kategori (pejabat).');

        // Tidak boleh memuat JTM, langsung_dosen, tanda_tangan_mandiri, nonaktif, SYS-LAINNYA, atau fallback hardcoded
        $this->assertFalse(str_contains($selectInner, "value=\"{$dtJtmPejabat}\""), 'Dropdown JTIK tidak boleh memuat jenis dokumen milik JTM.');
        $this->assertFalse(str_contains($selectInner, "value=\"{$dtLangsungDosen}\""), 'Dropdown tidak boleh memuat kategori langsung_dosen.');
        $this->assertFalse(str_contains($selectInner, "value=\"{$dtMandiri}\""), 'Dropdown tidak boleh memuat kategori tanda_tangan_mandiri.');
        $this->assertFalse(str_contains($selectInner, "value=\"{$dtInactive}\""), 'Dropdown tidak boleh memuat jenis dokumen nonaktif.');
        $this->assertFalse(str_contains($selectInner, 'Pengajuan Bebas Template (Lainnya)'), 'Dropdown tidak boleh memuat SYS-LAINNYA sebagai opsi reguler.');
        $this->assertFalse(str_contains($selectInner, 'Surat Pengantar Penelitian (Internal)'), 'Dropdown tidak boleh memuat opsi fallback hardcoded.');

        // Harus diakhiri oleh opsi lainnya
        $this->assertTrue(
            preg_match('/<option value="lainnya"[^>]*>\s*Lainnya \(Tulis Sendiri\)\s*<\/option>\s*$/s', trim($selectInner)) === 1,
            'Opsi Lainnya (Tulis Sendiri) harus berada di bagian akhir dropdown #select-jenis-surat.'
        );

        // Multi-jurusan JS harus memuat mapping jenis dokumen untuk JTM (101) & fungsi repopulasi
        $this->assertTrue(str_contains($html, "Uji Pejabat JTM {$tag}"), 'Payload JS multi-jurusan harus memuat jenis dokumen pejabat milik JTM (101).');
        $this->assertTrue(str_contains($html, 'docTypesByJurusan'), 'View harus mendefinisikan peta docTypesByJurusan untuk pergantian jurusan.');

        // Format directed_to tingkat jurusan tidak boleh menggandakan kata "Jurusan Jurusan"
        $this->assertFalse(str_contains($html, 'Admin Jurusan Jurusan'), 'HTML tidak boleh mengandung pengulangan "Admin Jurusan Jurusan".');
        $this->assertTrue(str_contains($html, 'Admin Jurusan Teknik Informatika dan Komputer'), 'HTML harus memuat format normal "Admin Jurusan Teknik Informatika dan Komputer".');
        $this->assertTrue(str_contains($html, 'stripUnitPrefix(group.name)'), 'JS onJurusanAffiliationChange() harus menggunakan stripUnitPrefix(group.name).');

        // Field Tanggal Kegiatan & Usulan Penandatangan harus dihapus
        $this->assertFalse(str_contains($html, 'input-activity-date'), 'Field Tanggal Kegiatan (#input-activity-date) harus dihapus.');
        $this->assertFalse(str_contains($html, 'name="activity_date"'), 'Input name="activity_date" harus dihapus.');
        $this->assertFalse(str_contains($html, 'Tanggal Kegiatan'), 'Label Tanggal Kegiatan harus dihapus.');
        $this->assertFalse(str_contains($html, 'select-signer-role'), 'Field Usulan Penandatangan (#select-signer-role) harus dihapus.');
        $this->assertFalse(str_contains($html, 'name="signer_role"'), 'Input name="signer_role" harus dihapus.');
        $this->assertFalse(str_contains($html, 'Usulan Penandatangan'), 'Label Usulan Penandatangan harus dihapus.');

        // Ditujukan Kepada opsional
        $this->assertTrue(str_contains($html, 'Ditujukan Kepada'), 'Label harus diubah menjadi Ditujukan Kepada.');
        $this->assertTrue(str_contains($html, '(Opsional)'), 'Label Ditujukan Kepada harus memiliki penanda (Opsional).');
        if (!preg_match('/<input[^>]*id="input-target-recipient"[^>]*>/i', $html, $recMatch)) {
            throw new RuntimeException('Input #input-target-recipient tidak ditemukan.');
        }
        $this->assertFalse(
            preg_match('/\brequired\b/i', $recMatch[0]) === 1,
            'Input #input-target-recipient tidak boleh memiliki atribut required.'
        );

        // Dibutuhkan Paling Lambat memiliki min = hari ini
        $today = date('Y-m-d');
        if (!preg_match('/<input[^>]*id="input-needed-by"[^>]*>/i', $html, $neededMatch)) {
            throw new RuntimeException('Input #input-needed-by tidak ditemukan.');
        }
        $this->assertTrue(
            str_contains($neededMatch[0], 'min="' . $today . '"'),
            'Input #input-needed-by harus memiliki atribut min="' . $today . '".'
        );
    }

    public function testStoreAcceptsValidPejabatAndLainnyaWithOptionalRecipientAndStoresNullForRemovedFields(): void {
        $dosen = $this->createMultiJurusanLecturerFixture(1, [101]);
        $tag = bin2hex(random_bytes(3));
        $dtJtikPejabat = $this->insertDocType("Uji Store Pejabat JTIK {$tag}", "UJI-ST-JTIK-{$tag}", 'pejabat', 'jurusan', 1, 1);
        $dtJtmPejabat = $this->insertDocType("Uji Store Pejabat JTM {$tag}", "UJI-ST-JTM-{$tag}", 'pejabat', 'jurusan', 101, 1);
        $today = date('Y-m-d');

        // 1. Valid pejabat JTIK dengan target_recipient kosong, tanpa activity_date dan signer_role, needed_by = hari ini
        $res1 = $this->invokeStore($dosen['user_id'], [
            'document_type_id'        => (string) $dtJtikPejabat,
            'target_recipient'        => '',
            'purpose'                 => 'Keperluan uji simpan pejabat tanpa tujuan',
            'needed_by'               => $today,
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => '1',
            'requester_note'          => 'Catatan opsional',
        ]);
        $this->assertSame(200, $res1['status'], 'Store valid tanpa target_recipient harus berhasil (200). Body: ' . $res1['raw']);
        $this->assertSame(true, $res1['body']['success'] ?? null, 'Response JSON harus success=true.');
        $reqId1 = (int) ($res1['body']['request_id'] ?? 0);
        $this->assertTrue($reqId1 > 0, 'request_id harus terisi.');
        $this->createdTicketIds[] = $reqId1;

        $row1 = $this->db->query("SELECT * FROM permintaan_dosen WHERE id = {$reqId1}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($row1), 'Baris permintaan_dosen harus tersimpan.');
        $this->assertSame(null, $row1['target_recipient'], 'target_recipient kosong harus disimpan sebagai NULL.');
        $this->assertSame(null, $row1['activity_date'], 'activity_date harus disimpan sebagai NULL.');
        $this->assertSame(null, $row1['signer_role'], 'signer_role harus disimpan sebagai NULL.');
        $this->assertSame($dtJtikPejabat, (int) $row1['document_type_id'], 'document_type_id harus sesuai.');

        // 2. Valid pejabat JTM saat memilih unit tujuan JTM (101)
        $res2 = $this->invokeStore($dosen['user_id'], [
            'document_type_id'        => (string) $dtJtmPejabat,
            'target_recipient'        => 'Mitra Industri JTM',
            'purpose'                 => 'Keperluan uji lintas jurusan JTM',
            'needed_by'               => date('Y-m-d', strtotime('+2 days')),
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Mesin',
            'target_academic_unit_id' => '101',
        ]);
        $this->assertSame(200, $res2['status'], 'Store jenis dokumen JTM untuk unit tujuan JTM harus berhasil. Body: ' . $res2['raw']);
        $reqId2 = (int) ($res2['body']['request_id'] ?? 0);
        $this->createdTicketIds[] = $reqId2;

        // 3. Valid opsi 'lainnya' dipetakan ke SYS-LAINNYA + kategori 'Lainnya' + getDetail memuat document_type_code
        $res3 = $this->invokeStore($dosen['user_id'], [
            'document_type_id'        => 'lainnya',
            'nama_surat_kustom'       => "Surat Kustom Uji {$tag}",
            'target_recipient'        => '',
            'purpose'                 => 'Keperluan uji lainnya',
            'needed_by'               => date('Y-m-d', strtotime('+3 days')),
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => '1',
        ]);
        $this->assertSame(200, $res3['status'], 'Store opsi lainnya harus berhasil. Body: ' . $res3['raw']);
        $reqId3 = (int) ($res3['body']['request_id'] ?? 0);
        $this->createdTicketIds[] = $reqId3;

        $detail3 = (new \App\Models\PermintaanDosen())->getDetail($reqId3);
        $this->assertTrue(is_array($detail3), 'getDetail() harus menemukan tiket Lainnya.');
        $this->assertSame('SYS-LAINNYA', $detail3['document_type_code'] ?? null, 'getDetail() harus mengembalikan document_type_code = SYS-LAINNYA.');
        $this->assertSame('Lainnya', $detail3['document_type_category'] ?? null, 'document_type_category harus Lainnya.');
        $this->assertSame("Surat Kustom Uji {$tag}", $detail3['title'] ?? null, 'title harus berasal dari nama_surat_kustom.');
        $this->assertTrue(array_key_exists('target_recipient', $detail3), 'getDetail() harus memiliki key target_recipient.');
        $this->assertSame(null, $detail3['target_recipient'], 'target_recipient harus NULL.');
        $this->assertTrue(array_key_exists('activity_date', $detail3), 'getDetail() harus memiliki key activity_date.');
        $this->assertSame(null, $detail3['activity_date'], 'activity_date harus NULL.');
        $this->assertTrue(array_key_exists('signer_role', $detail3), 'getDetail() harus memiliki key signer_role.');
        $this->assertSame(null, $detail3['signer_role'], 'signer_role harus NULL.');
    }

    public function testStoreRejectsOutOfScopeNonPejabatInactiveHiddenAndInvalidFields(): void {
        $dosen = $this->createMultiJurusanLecturerFixture(1, [101]);
        $tag = bin2hex(random_bytes(3));
        $dtJtikPejabat = $this->insertDocType("Uji Reject Valid {$tag}", "UJI-RJ-VAL-{$tag}", 'pejabat', 'jurusan', 1, 1);
        $dtJtmPejabat = $this->insertDocType("Uji Reject JTM {$tag}", "UJI-RJ-JTM-{$tag}", 'pejabat', 'jurusan', 101, 1);
        $dtLangsungDosen = $this->insertDocType("Uji Reject LD {$tag}", "UJI-RJ-LD-{$tag}", 'langsung_dosen', 'dosen', 1, 1);
        $dtMandiri = $this->insertDocType("Uji Reject TTM {$tag}", "UJI-RJ-TTM-{$tag}", 'tanda_tangan_mandiri', 'none', 1, 1);
        $dtInactive = $this->insertDocType("Uji Reject Inact {$tag}", "UJI-RJ-IN-{$tag}", 'pejabat', 'jurusan', 1, 0);
        $sysLainnyaId = (int) ((new \App\Models\DocumentType())->findActiveLainnyaType()['id'] ?? 0);
        $this->assertTrue($sysLainnyaId > 0, 'SYS-LAINNYA harus tersedia.');

        $basePayload = [
            'document_type_id'        => (string) $dtJtikPejabat,
            'target_recipient'        => 'Instansi Uji',
            'purpose'                 => 'Keperluan valid',
            'needed_by'               => date('Y-m-d', strtotime('+2 days')),
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => '1',
        ];

        $badDocTypeCases = [
            'langsung_dosen'       => (string) $dtLangsungDosen,
            'tanda_tangan_mandiri' => (string) $dtMandiri,
            'inactive'             => (string) $dtInactive,
            'sys_lainnya_numeric'  => (string) $sysLainnyaId,
            'out_of_scope_jtm'     => (string) $dtJtmPejabat,
            'non_numeric'          => 'abc',
        ];
        foreach ($badDocTypeCases as $label => $badId) {
            $payload = $basePayload;
            $payload['document_type_id'] = $badId;
            $res = $this->invokeStore($dosen['user_id'], $payload);
            $this->assertSame(422, $res['status'], "Kasus {$label} harus ditolak dengan HTTP 422.");
            $this->assertTrue(isset($res['body']['errors']['document_type_id']), "Kasus {$label} harus mengembalikan error pada document_type_id.");
        }

        // Lainnya tanpa nama_surat_kustom
        $resCustomEmpty = $this->invokeStore($dosen['user_id'], array_merge($basePayload, [
            'document_type_id'  => 'lainnya',
            'nama_surat_kustom' => '',
        ]));
        $this->assertSame(422, $resCustomEmpty['status'], 'Opsi lainnya tanpa nama_surat_kustom harus ditolak (422).');
        $this->assertTrue(isset($resCustomEmpty['body']['errors']['nama_surat_kustom']), 'Error harus berada di field nama_surat_kustom.');

        // target_recipient > 255 karakter
        $resLongRec = $this->invokeStore($dosen['user_id'], array_merge($basePayload, [
            'target_recipient' => str_repeat('A', 256),
        ]));
        $this->assertSame(422, $resLongRec['status'], 'target_recipient > 255 karakter harus ditolak (422).');
        $this->assertTrue(isset($resLongRec['body']['errors']['target_recipient']), 'Error harus berada di field target_recipient.');

        // needed_by sebelum hari ini
        $resPastDate = $this->invokeStore($dosen['user_id'], array_merge($basePayload, [
            'needed_by' => date('Y-m-d', strtotime('-1 day')),
        ]));
        $this->assertSame(422, $resPastDate['status'], 'needed_by sebelum hari ini harus ditolak (422).');
        $this->assertTrue(isset($resPastDate['body']['errors']['needed_by']), 'Error harus berada di field needed_by.');

        // needed_by tanggal kalender tidak valid (2026-02-31)
        $resInvalidCalendarDate = $this->invokeStore($dosen['user_id'], array_merge($basePayload, [
            'needed_by' => '2026-02-31',
        ]));
        $this->assertSame(422, $resInvalidCalendarDate['status'], 'needed_by tanggal kalender tidak valid (2026-02-31) harus ditolak (422).');
        $this->assertTrue(isset($resInvalidCalendarDate['body']['errors']['needed_by']), 'Error harus berada di field needed_by untuk tanggal kalender tidak valid.');

        // purpose kosong
        $resEmptyPurpose = $this->invokeStore($dosen['user_id'], array_merge($basePayload, [
            'purpose' => '   ',
        ]));
        $this->assertSame(422, $resEmptyPurpose['status'], 'purpose kosong harus ditolak (422).');
        $this->assertTrue(isset($resEmptyPurpose['body']['errors']['purpose']), 'Error harus berada di field purpose.');
    }

    public function testReapplyWorksWithoutActivityDateAndSignerRoleForPejabatAndLainnya(): void {
        $dosen = $this->createMultiJurusanLecturerFixture(1, [101]);
        $tag = bin2hex(random_bytes(3));
        $dtJtmPejabat = $this->insertDocType("Uji Reapply JTM {$tag}", "UJI-RA-JTM-{$tag}", 'pejabat', 'jurusan', 101, 1);
        $sysLainnya = (new \App\Models\DocumentType())->findActiveLainnyaType();
        $this->assertTrue(!empty($sysLainnya['id']), 'SYS-LAINNYA harus tersedia.');

        $requestModel = new \App\Models\PermintaanDosen();
        // Tiket A: pejabat JTM dengan needed_by lampau & activity_date/signer_role/target_recipient NULL
        $ticketA = $requestModel->createRequest([
            'user_id'                 => $dosen['user_id'],
            'title'                   => "Uji Reapply JTM {$tag}",
            'document_type_id'        => $dtJtmPejabat,
            'document_type_category'  => 'pejabat',
            'target_recipient'        => null,
            'purpose'                 => "Keperluan Reapply JTM {$tag}",
            'activity_date'           => null,
            'needed_by'               => date('Y-m-d', strtotime('-3 days')),
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Mesin',
            'target_academic_unit_id' => 101,
            'signer_role'             => null,
            'requester_note'          => "Catatan Reapply {$tag}",
        ]);
        $this->createdTicketIds[] = (int) $ticketA['id'];

        $futureDate = date('Y-m-d', strtotime('+5 days'));
        // Tiket B: Lainnya (SYS-LAINNYA) dengan needed_by masa depan
        $ticketB = $requestModel->createRequest([
            'user_id'                 => $dosen['user_id'],
            'title'                   => "Judul Kustom Reapply {$tag}",
            'document_type_id'        => (int) $sysLainnya['id'],
            'document_type_category'  => 'Lainnya',
            'target_recipient'        => "Mitra Reapply {$tag}",
            'purpose'                 => "Keperluan Reapply Lainnya {$tag}",
            'activity_date'           => null,
            'needed_by'               => $futureDate,
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => 1,
            'signer_role'             => null,
            'requester_note'          => null,
        ]);
        $this->createdTicketIds[] = (int) $ticketB['id'];

        $uid = $dosen['user_id'];
        $resA = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET['reapply'] = '{$ticketA['id']}';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_reapply_a_');

        $this->assertSame(0, $resA['code'], 'Reapply tiket pejabat harus render tanpa error: ' . $resA['stderr']);
        $htmlA = $resA['stdout'];
        $this->assertTrue(str_contains($htmlA, "value=\"{$dtJtmPejabat}\" data-name=\"Uji Reapply JTM {$tag}\" selected"), 'Reapply tiket JTM harus memilih JTM dan menandai jenis surat JTM sebagai selected.');
        $this->assertTrue(str_contains($htmlA, "Keperluan Reapply JTM {$tag}"), 'Reapply harus mengisi ulang purpose.');
        $this->assertTrue(str_contains($htmlA, "Catatan Reapply {$tag}"), 'Reapply harus mengisi ulang requester_note.');
        $this->assertFalse(str_contains($htmlA, date('Y-m-d', strtotime('-3 days'))), 'Reapply dengan needed_by lampau tidak boleh mengisi tanggal lampau.');

        $resB = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET['reapply'] = '{$ticketB['id']}';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_reapply_b_');

        $this->assertSame(0, $resB['code'], 'Reapply tiket Lainnya harus render tanpa error: ' . $resB['stderr']);
        $htmlB = $resB['stdout'];
        $this->assertTrue(str_contains($htmlB, '<option value="lainnya" selected>Lainnya (Tulis Sendiri)</option>'), 'Reapply tiket Lainnya harus memilih opsi lainnya.');
        $this->assertTrue(str_contains($htmlB, "value=\"Judul Kustom Reapply {$tag}\""), 'Reapply tiket Lainnya harus mengisi nama_surat_kustom.');
        $this->assertTrue(str_contains($htmlB, "value=\"Mitra Reapply {$tag}\""), 'Reapply tiket Lainnya harus mengisi target_recipient.');
        $this->assertTrue(str_contains($htmlB, "value=\"{$futureDate}\""), 'Reapply dengan needed_by >= hari ini harus mengisi needed_by.');

        // Tiket C: legacy langsung_dosen atau jenis nonaktif -> placeholder "Pilih jenis surat..." harus tetap selected
        $dtLangsungDosen = $this->insertDocType("Uji Reapply LD {$tag}", "UJI-RA-LD-{$tag}", 'langsung_dosen', 'dosen', 1, 1);
        $ticketC = $requestModel->createRequest([
            'user_id'                 => $dosen['user_id'],
            'title'                   => "Uji Reapply LD {$tag}",
            'document_type_id'        => $dtLangsungDosen,
            'document_type_category'  => 'langsung_dosen',
            'target_recipient'        => "Mitra Legacy {$tag}",
            'purpose'                 => "Keperluan Reapply Legacy {$tag}",
            'activity_date'           => null,
            'needed_by'               => $futureDate,
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => 1,
            'signer_role'             => null,
        ]);
        $this->createdTicketIds[] = (int) $ticketC['id'];

        $resC = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET['reapply'] = '{$ticketC['id']}';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_reapply_c_');

        $this->assertSame(0, $resC['code'], 'Reapply tiket legacy langsung_dosen harus render tanpa error: ' . $resC['stderr']);
        $htmlC = $resC['stdout'];
        if (!preg_match('/<select[^>]*id="select-jenis-surat"[^>]*>(.*?)<\/select>/s', $htmlC, $mC)) {
            throw new RuntimeException('Gagal mengekstrak #select-jenis-surat pada reapply legacy.');
        }
        $selectInnerC = $mC[1];
        $this->assertTrue(
            str_contains($selectInnerC, '<option value="" disabled selected>Pilih jenis surat...</option>'),
            'Reapply tiket dengan jenis tidak tersedia/non-pejabat harus menjaga placeholder disabled selected.'
        );
        $this->assertSame(
            1,
            substr_count($selectInnerC, ' selected'),
            'Hanya placeholder yang boleh bertanda selected ketika jenis dokumen reapply tidak tersedia.'
        );
    }

    public function testNonAjaxValidationRedirectPreservesOldInputInRenderedCreateHtml(): void {
        $dosen = $this->createMultiJurusanLecturerFixture(1, [101]);
        $tag = bin2hex(random_bytes(3));
        $dtJtmPejabat = $this->insertDocType("Uji OldInput JTM {$tag}", "UJI-OI-JTM-{$tag}", 'pejabat', 'jurusan', 101, 1);
        $uid = $dosen['user_id'];

        $postPayload = [
            'document_type_id'        => (string) $dtJtmPejabat,
            'target_recipient'        => "Instansi OldInput {$tag}",
            'purpose'                 => "Keperluan OldInput {$tag}",
            'needed_by'               => '2026-02-31',
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Mesin',
            'target_academic_unit_id' => '101',
            'requester_note'          => "Catatan OldInput {$tag}",
        ];
        $postExport = var_export($postPayload, true);

        // Jalankan store() non-AJAX (gagal validasi -> set Session old_input & redirect) lalu create() pada sesi yang sama
        $resFlow = IsolatedPhpRunner::run(<<<PHP
\$resp = new class extends \Core\Response {
    public ?string \$redirectedTo = null;
    public function redirect(string \$url): void {
        \$this->redirectedTo = \$url;
    }
};
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = {$postExport};
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'dosen');
\$ctrl = new \\App\\Controllers\\Dosen\\MintaSuratController();
\$ctrl->store(new \\Core\\Request(), \$resp);
\$oldAfterStore = \\App\\Helpers\\Session::has('old_input') ? '1' : '0';

\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_POST = [];
ob_start();
\$ctrl->create(new \\Core\\Request(), new \\Core\\Response());
\$html = ob_get_clean();
\$oldAfterCreate = \\App\\Helpers\\Session::has('old_input') ? '1' : '0';

echo json_encode([
    'redirected_to'    => \$resp->redirectedTo,
    'old_after_store'  => \$oldAfterStore,
    'old_after_create' => \$oldAfterCreate,
    'html'             => \$html,
]);
PHP, '.tmp_t02_nonajax_flow_');

        $this->assertSame(0, $resFlow['code'], 'Alur non-AJAX store()->create() harus sukses: ' . $resFlow['stderr']);
        $flowData = json_decode(trim($resFlow['stdout']), true);
        if (!is_array($flowData)) {
            throw new RuntimeException('Output JSON alur non-AJAX tidak valid: ' . $resFlow['stdout']);
        }
        $this->assertSame('/dosen/minta-surat/create', $flowData['redirected_to'] ?? null, 'store() non-AJAX gagal validasi harus redirect ke /dosen/minta-surat/create.');
        $this->assertSame('1', $flowData['old_after_store'] ?? null, 'old_input harus tersimpan di session setelah store() gagal validasi.');
        $this->assertSame('0', $flowData['old_after_create'] ?? null, 'old_input harus dibersihkan setelah render() selesai.');

        $html = (string) ($flowData['html'] ?? '');
        $this->assertTrue(str_contains($html, "value=\"Instansi OldInput {$tag}\""), 'Rendered HTML harus mempertahankan target_recipient dari old_input.');
        $this->assertTrue(str_contains($html, "Keperluan OldInput {$tag}"), 'Rendered HTML harus mempertahankan purpose dari old_input.');
        $this->assertTrue(str_contains($html, "Catatan OldInput {$tag}"), 'Rendered HTML harus mempertahankan requester_note dari old_input.');
        $this->assertTrue(str_contains($html, "value=\"{$dtJtmPejabat}\" data-name=\"Uji OldInput JTM {$tag}\" selected"), 'Rendered HTML harus mempertahankan jenis dokumen JTM terpilih dari old_input.');
    }

    /**
     * @param array<string, mixed> $post
     * @return array{status: int, body: array<string, mixed>, raw: string}
     */
    private function invokeStore(int $userId, array $post): array {
        $postExport = var_export($post, true);
        $res = IsolatedPhpRunner::run(<<<PHP
register_shutdown_function(static function (): void {
    echo "\n__HTTP_STATUS__=" . http_response_code();
});
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = {$postExport};
\\App\\Helpers\\Session::set('user_id', {$userId});
\\App\\Helpers\\Session::set('role', 'dosen');
(new \\App\\Controllers\\Dosen\\MintaSuratController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t02_store_');

        $raw = $res['stdout'];
        $status = 200;
        if (preg_match('/\n__HTTP_STATUS__=(\d+)\s*$/', $raw, $m)) {
            $status = (int) $m[1];
            $rawJson = substr($raw, 0, -strlen($m[0]));
        } else {
            $rawJson = $raw;
        }
        $decoded = json_decode(trim($rawJson), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Response store() bukan JSON valid: ' . $raw . ' | stderr: ' . $res['stderr']);
        }
        return [
            'status' => $status,
            'body'   => $decoded,
            'raw'    => $raw,
        ];
    }

    private function insertDocType(
        string $name,
        string $code,
        string $category,
        string $reviewScope,
        ?int $academicUnitId,
        int $isActive
    ): int {
        $this->db->exec(
            "SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE((SELECT MAX(id) FROM document_types), 1), (SELECT MAX(id) IS NOT NULL FROM document_types))"
        );
        $stmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
            VALUES (:name, :code, :category, :review_scope, :unit_id, 0, :is_active)
            RETURNING id
        ");
        $stmt->execute([
            'name'         => $name,
            'code'         => $code,
            'category'     => $category,
            'review_scope' => $reviewScope,
            'unit_id'      => $academicUnitId,
            'is_active'    => $isActive,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdDocTypeIds[] = $id;
        return $id;
    }

    /**
     * @param int[] $extraJurusanIds
     * @return array{user_id: int, lecturer_id: int}
     */
    private function createMultiJurusanLecturerFixture(int $homebaseJurusanId, array $extraJurusanIds): array {
        $suffix = bin2hex(random_bytes(4));
        $email = "test.t02.{$suffix}@politeknik.ac.id";
        $nip = '7777' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);

        $stmtUser = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (:email, 'hash', 'dosen', 1) RETURNING id");
        $stmtUser->execute(['email' => $email]);
        $userId = (int) $stmtUser->fetchColumn();

        $stmtLect = $this->db->prepare("INSERT INTO lecturers (user_id, nip, name, academic_unit_id, position) VALUES (:uid, :nip, :name, :unit_id, 'Dosen Pengajar') RETURNING id");
        $stmtLect->execute([
            'uid'     => $userId,
            'nip'     => $nip,
            'name'    => "Dosen T02 {$suffix}",
            'unit_id' => $homebaseJurusanId,
        ]);
        $lecturerId = (int) $stmtLect->fetchColumn();

        $stmtAff = $this->db->prepare("INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary) VALUES (:lid, :uid, :is_primary)");
        $stmtAff->execute(['lid' => $lecturerId, 'uid' => $homebaseJurusanId, 'is_primary' => 1]);
        foreach ($extraJurusanIds as $extraId) {
            $stmtAff->execute(['lid' => $lecturerId, 'uid' => $extraId, 'is_primary' => 0]);
        }

        $fixture = ['user_id' => $userId, 'lecturer_id' => $lecturerId];
        $this->createdLecturers[] = $fixture;
        return $fixture;
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertFalse(bool $condition, string $message): void {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')');
        }
    }
}
