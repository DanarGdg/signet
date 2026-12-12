<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Fondasi Ekspansi Status `permintaan_dosen` (Ticket 01):
 * - Migrasi expand-phase idempoten menerima status 'ditolak' & 'dibatalkan' tanpa mengubah baris eksisting
 * - Konstanta & helper kanonik status aktif/final serta pembedaan penolakan Staff TU vs pembatalan Dosen
 * - Kueri daftar, penghitungan tab, dan detail sisi Staff TU & Dosen untuk 'ditolak', 'dibatalkan', & legacy 'dialihkan'
 * - Proteksi final-status pada mutasi PermintaanDosen & DocumentWorkflow::signStep
 */
class PermintaanDosenStatusExpandFoundationTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocIds = [];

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
        $results = [];
        $methods = [
            'testDatabaseConstraintAllowsDitolakAndDibatalkanAndMigrationIsIdempotent',
            'testCanonicalStatusConstantsAndHelpers',
            'testStaffAndRequesterQueriesCountsAndDetailRecognizeDitolakAndDibatalkan',
            'testFinalStatusGuardsProtectDitolakAndDibatalkanInModelAndDocumentWorkflow',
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
                $stmtCodes = $db->prepare("SELECT request_code FROM permintaan_dosen WHERE id IN ({$marks})");
                $stmtCodes->execute($this->createdRequestIds);
                foreach ($stmtCodes->fetchAll(PDO::FETCH_COLUMN) as $code) {
                    if (is_string($code) && $code !== '') {
                        $db->prepare('DELETE FROM notifications WHERE message LIKE ?')->execute(["%{$code}%"]);
                        $db->prepare('DELETE FROM audit_logs WHERE description LIKE ?')->execute(["%{$code}%"]);
                    }
                }
                $db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$marks})")->execute($this->createdRequestIds);
                $db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$marks})")->execute($this->createdRequestIds);
                $this->createdRequestIds = [];
            }

            if (!empty($this->createdDocIds)) {
                TestDbCleanup::deleteDocuments($db, $this->createdDocIds, true);
                $this->createdDocIds = [];
            }
        });
    }

    /**
     * @return array{jurusan_id:int, jurusan_unit_ids:int[], doc_type_id:int, lecturer_id:int}
     */
    private function resolveJtikFixtures(): array {
        $subModel = new StaffSubmission();
        $jtikCtx = $subModel->staffContext(2);
        $this->assertTrue($jtikCtx !== null, 'Konteks Staff TU JTIK (user 2) harus tersedia.');

        $jurusanId = (int) $jtikCtx['jurusan_id'];
        $lecturerId = (int) $this->db->query("
            SELECT l.user_id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.is_active = 1
              AND (au.id = {$jurusanId} OR au.parent_id = {$jurusanId})
            ORDER BY l.user_id ASC
            LIMIT 1
        ")->fetchColumn();
        $this->assertTrue($lecturerId > 0, 'Harus tersedia dosen aktif JTIK.');

        $docTypes = $subModel->documentTypes($jtikCtx['doc_type_unit_ids']);
        $this->assertTrue(!empty($docTypes), 'Harus tersedia jenis dokumen aktif JTIK.');

        return [
            'jurusan_id'       => $jurusanId,
            'jurusan_unit_ids' => $jtikCtx['jurusan_unit_ids'],
            'doc_type_id'      => (int) $docTypes[0]['id'],
            'lecturer_id'      => $lecturerId,
        ];
    }

    private function insertTempTicket(array $attrs): int {
        $code = $attrs['request_code'] ?? ('PMT-T01-' . strtoupper(bin2hex(random_bytes(4))));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                needed_by, directed_to, signer_role, status, cancel_reason,
                is_sent_without_official, related_document_id,
                created_at, updated_at
            ) VALUES (
                :code, :title, :dt_id, 'Kegiatan',
                :requester_id, :assigned_staff_id, 'Instansi Uji', 'Keperluan Uji Ticket 01',
                (CURRENT_DATE + INTERVAL '5 days')::DATE, 'Admin Prodi', 'Kajur', :status, :cancel_reason,
                :is_sent_without_official, :related_document_id,
                NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'                     => $code,
            'title'                    => $attrs['title'] ?? ('Uji Ticket 01 ' . $code),
            'dt_id'                    => $attrs['document_type_id'] ?? 1,
            'requester_id'             => $attrs['requester_id'] ?? 7,
            'assigned_staff_id'        => $attrs['assigned_staff_id'] ?? null,
            'status'                   => $attrs['status'] ?? 'baru',
            'cancel_reason'            => $attrs['cancel_reason'] ?? null,
            'is_sent_without_official' => $attrs['is_sent_without_official'] ?? 0,
            'related_document_id'      => $attrs['related_document_id'] ?? null,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return $id;
    }

    /**
     * @return array{total:int, by_status:array<string, int>}
     */
    private function snapshotStatusDistribution(PDO $db): array {
        $total = (int) $db->query('SELECT COUNT(*) FROM permintaan_dosen')->fetchColumn();
        $rows = $db->query('SELECT status, COUNT(*) AS cnt FROM permintaan_dosen GROUP BY status ORDER BY status')->fetchAll(PDO::FETCH_ASSOC);
        $byStatus = [];
        foreach ($rows as $row) {
            $byStatus[(string) $row['status']] = (int) $row['cnt'];
        }
        return ['total' => $total, 'by_status' => $byStatus];
    }

    public function testDatabaseConstraintAllowsDitolakAndDibatalkanAndMigrationIsIdempotent(): void {
        $migrationFile = BASE_PATH . '/database/migration_permintaan_dosen_status_contract.sql';
        $this->assertTrue(is_file($migrationFile), 'File migrasi database/migration_permintaan_dosen_status_contract.sql harus ada.');
        $sql = (string) file_get_contents($migrationFile);
        $this->assertTrue(trim($sql) !== '', 'File migrasi tidak boleh kosong.');

        // 1. Rekam jumlah baris dan distribusi status sebelum menjalankan migrasi
        $before = $this->snapshotStatusDistribution($this->db);

        // 2. Eksekusi skrip migrasi kontrak secara nyata DUA KALI terhadap PostgreSQL untuk memastikan idempoten & non-destruktif
        $this->db->exec($sql);
        $afterRun1 = $this->snapshotStatusDistribution($this->db);
        $this->assertTrue(
            $afterRun1 === $before,
            'Eksekusi migrasi kontrak pertama pada data kanonik tidak boleh mengubah atau menghapus baris data eksisting.'
        );

        $this->db->exec($sql);
        $afterRun2 = $this->snapshotStatusDistribution($this->db);
        $this->assertTrue(
            $afterRun2 === $before,
            'Eksekusi migrasi kontrak kedua (idempoten) harus berhasil tanpa error dan mempertahankan seluruh baris data.'
        );

        // 3. Verifikasi CHECK constraint status terpasang dengan nama permintaan_dosen_status_check
        $conName = $this->db->query("
            SELECT c.conname
            FROM pg_constraint c
            JOIN pg_class t ON t.oid = c.conrelid
            JOIN pg_namespace n ON n.oid = t.relnamespace
            WHERE n.nspname = current_schema()
              AND t.relname = 'permintaan_dosen'
              AND c.contype = 'c'
              AND pg_get_constraintdef(c.oid) ILIKE '%status%'
              AND pg_get_constraintdef(c.oid) NOT ILIKE '%is_sent_without_official%'
            LIMIT 1
        ")->fetchColumn();
        $this->assertTrue($conName === 'permintaan_dosen_status_check', 'Nama CHECK constraint status harus permintaan_dosen_status_check.');

        // 4. Cek constraint mengizinkan semua 5 status kanonik
        $allowed = ['baru', 'diproses', 'selesai', 'ditolak', 'dibatalkan'];
        foreach ($allowed as $st) {
            $id = $this->insertTempTicket([
                'title'  => 'Uji Status DB ' . $st,
                'status' => $st,
            ]);
            $savedStatus = $this->db->query("SELECT status FROM permintaan_dosen WHERE id = {$id}")->fetchColumn();
            $this->assertTrue($savedStatus === $st, "Status '{$st}' harus dapat disimpan ke tabel permintaan_dosen.");
        }

        // 5. Pastikan status lama ('dialihkan', 'menunggu_info') dan status tidak valid ditolak oleh CHECK constraint
        foreach (['dialihkan', 'menunggu_info', 'status_tidak_valid'] as $rejectedStatus) {
            $invalidRejected = false;
            try {
                $this->insertTempTicket(['status' => $rejectedStatus]);
            } catch (Throwable $e) {
                $invalidRejected = true;
            }
            $this->assertTrue($invalidRejected, "Status '{$rejectedStatus}' harus ditolak oleh CHECK constraint permintaan_dosen.");
        }
    }

    public function testCanonicalStatusConstantsAndHelpers(): void {
        // 1. Konstanta kanonik pasca-kontraksi
        $this->assertTrue(PermintaanDosen::STATUS_BARU === 'baru', 'STATUS_BARU harus baru.');
        $this->assertTrue(PermintaanDosen::STATUS_DIPROSES === 'diproses', 'STATUS_DIPROSES harus diproses.');
        $this->assertTrue(PermintaanDosen::STATUS_SELESAI === 'selesai', 'STATUS_SELESAI harus selesai.');
        $this->assertTrue(PermintaanDosen::STATUS_DITOLAK === 'ditolak', 'STATUS_DITOLAK harus ditolak.');
        $this->assertTrue(PermintaanDosen::STATUS_DIBATALKAN === 'dibatalkan', 'STATUS_DIBATALKAN harus dibatalkan.');

        $this->assertTrue(
            PermintaanDosen::ACTIVE_STATUSES === ['baru', 'diproses'],
            'ACTIVE_STATUSES harus memuat baru dan diproses saja.'
        );
        $this->assertTrue(
            PermintaanDosen::FINAL_STATUSES === ['selesai', 'ditolak', 'dibatalkan'],
            'FINAL_STATUSES harus memuat selesai, ditolak, dan dibatalkan saja.'
        );
        $this->assertTrue(
            PermintaanDosen::activeStatusesSql() === "'baru', 'diproses'",
            'activeStatusesSql() harus dibangun dari ACTIVE_STATUSES.'
        );
        $this->assertTrue(
            PermintaanDosen::finalStatusesSql() === "'selesai', 'ditolak', 'dibatalkan'",
            'finalStatusesSql() harus dibangun dari FINAL_STATUSES.'
        );
        $this->assertTrue(
            in_array('ditolak', PermintaanDosen::ALLOWED_TABS, true)
            && in_array('dibatalkan', PermintaanDosen::ALLOWED_TABS, true)
            && !in_array('dialihkan', PermintaanDosen::ALLOWED_TABS, true)
            && !in_array('menunggu_info', PermintaanDosen::ALLOWED_TABS, true)
            && in_array('semua_aktif', PermintaanDosen::ALLOWED_TABS, true)
            && in_array('semua', PermintaanDosen::ALLOWED_TABS, true),
            'ALLOWED_TABS harus mencakup ditolak, dibatalkan, serta tidak memuat dialihkan/menunggu_info.'
        );

        $this->assertTrue(PermintaanDosen::normalizeTab('ditolak') === 'ditolak', 'normalizeTab harus menerima ditolak.');
        $this->assertTrue(PermintaanDosen::normalizeTab('dibatalkan') === 'dibatalkan', 'normalizeTab harus menerima dibatalkan.');
        $this->assertTrue(PermintaanDosen::normalizeTab(' DITOLAK ') === 'ditolak', 'normalizeTab harus menormalkan huruf besar dan spasi.');
        $this->assertTrue(PermintaanDosen::normalizeTab('dialihkan') === 'semua_aktif', 'normalizeTab harus fallback ke semua_aktif untuk tab legacy dialihkan.');
        $this->assertTrue(PermintaanDosen::normalizeTab('invalid_tab') === 'semua_aktif', 'normalizeTab harus fallback ke semua_aktif untuk tab tak dikenal.');

        // 2. isActiveStatus & isFinalStatus (termasuk normalisasi case/spasi/null)
        foreach (['baru', 'diproses', ' BARU '] as $st) {
            $this->assertTrue(PermintaanDosen::isActiveStatus($st), "isActiveStatus('{$st}') harus true.");
            $this->assertTrue(!PermintaanDosen::isFinalStatus($st), "isFinalStatus('{$st}') harus false.");
        }
        foreach (['selesai', 'ditolak', 'dibatalkan', ' DITOLAK ', 'Dibatalkan'] as $st) {
            $this->assertTrue(PermintaanDosen::isFinalStatus($st), "isFinalStatus('{$st}') harus true.");
            $this->assertTrue(!PermintaanDosen::isActiveStatus($st), "isActiveStatus('{$st}') harus false.");
        }
        foreach (['dialihkan', 'menunggu_info'] as $legacy) {
            $this->assertTrue(!PermintaanDosen::isActiveStatus($legacy) && !PermintaanDosen::isFinalStatus($legacy), "Status legacy '{$legacy}' bukan status aktif maupun final.");
        }
        $this->assertTrue(!PermintaanDosen::isActiveStatus(null) && !PermintaanDosen::isFinalStatus(null), 'Status null bukan aktif maupun final.');
        $this->assertTrue(!PermintaanDosen::isActiveStatus('') && !PermintaanDosen::isFinalStatus(''), 'Status kosong bukan aktif maupun final.');

        // 3. Pembedaan tegas penolakan oleh Staff TU vs pembatalan oleh Dosen
        $this->assertTrue(PermintaanDosen::isRejectedByStaff('ditolak') === true, "isRejectedByStaff('ditolak') harus true.");
        $this->assertTrue(PermintaanDosen::isRejectedByStaff('dibatalkan') === false, "isRejectedByStaff('dibatalkan') harus false.");
        $this->assertTrue(PermintaanDosen::isRejectedByStaff('dialihkan') === false, "isRejectedByStaff('dialihkan') harus false.");
        $this->assertTrue(PermintaanDosen::isRejectedByStaff('selesai') === false, "isRejectedByStaff('selesai') harus false.");

        $this->assertTrue(PermintaanDosen::isCancelledByDosen('dibatalkan') === true, "isCancelledByDosen('dibatalkan') harus true.");
        $this->assertTrue(PermintaanDosen::isCancelledByDosen('ditolak') === false, "isCancelledByDosen('ditolak') harus false.");
        $this->assertTrue(PermintaanDosen::isCancelledByDosen('dialihkan') === false, "isCancelledByDosen('dialihkan') harus false.");
        $this->assertTrue(PermintaanDosen::isCancelledByDosen('baru') === false, "isCancelledByDosen('baru') harus false.");

        $this->assertTrue(
            PermintaanDosen::isRejectedByStaff(['status' => 'ditolak', 'assigned_staff_id' => null]) === true,
            'Status ditolak selalu dianggap ditolak oleh Staff TU.'
        );
        $this->assertTrue(
            PermintaanDosen::isRejectedByStaff(['status' => 'dialihkan', 'assigned_staff_id' => 2]) === false,
            'Status legacy dialihkan tidak lagi dianggap penolakan Staff TU pasca-kontraksi.'
        );

        $this->assertTrue(
            PermintaanDosen::isCancelledByDosen(['status' => 'dibatalkan', 'assigned_staff_id' => 2]) === true,
            'Status dibatalkan selalu dianggap dibatalkan oleh Dosen.'
        );
        $this->assertTrue(
            PermintaanDosen::isCancelledByDosen(['status' => 'dialihkan', 'assigned_staff_id' => null]) === false,
            'Status legacy dialihkan tidak lagi dianggap pembatalan Dosen pasca-kontraksi.'
        );
    }

    public function testStaffAndRequesterQueriesCountsAndDetailRecognizeDitolakAndDibatalkan(): void {
        $fx = $this->resolveJtikFixtures();
        $jurusanUnitIds = $fx['jurusan_unit_ids'];
        $lecturerId = $fx['lecturer_id'];

        $marker = 'T01Q_' . strtoupper(bin2hex(random_bytes(3)));
        $model = new PermintaanDosen();

        $beforeStaffCounts = $model->getCounts($jurusanUnitIds);
        $beforeReqCounts = $model->getCountsByRequester($lecturerId);

        $ditolakId = $this->insertTempTicket([
            'title'             => "{$marker}_DITOLAK",
            'document_type_id'  => $fx['doc_type_id'],
            'requester_id'      => $lecturerId,
            'assigned_staff_id' => 2,
            'status'            => 'ditolak',
            'cancel_reason'     => 'Berkas tidak sesuai ketentuan TU',
        ]);
        $dibatalkanId = $this->insertTempTicket([
            'title'             => "{$marker}_DIBATALKAN",
            'document_type_id'  => $fx['doc_type_id'],
            'requester_id'      => $lecturerId,
            'assigned_staff_id' => null,
            'status'            => 'dibatalkan',
            'cancel_reason'     => 'Kegiatan dibatalkan oleh dosen',
        ]);

        // 1. Staff TU getCounts
        $afterStaffCounts = $model->getCounts($jurusanUnitIds);
        $this->assertTrue(array_key_exists('ditolak', $afterStaffCounts), 'getCounts() harus memiliki kunci ditolak.');
        $this->assertTrue(array_key_exists('dibatalkan', $afterStaffCounts), 'getCounts() harus memiliki kunci dibatalkan.');
        $this->assertTrue(
            $afterStaffCounts['ditolak'] === ($beforeStaffCounts['ditolak'] ?? 0) + 1,
            'getCounts()[ditolak] harus bertambah 1.'
        );
        $this->assertTrue(
            $afterStaffCounts['dibatalkan'] === ($beforeStaffCounts['dibatalkan'] ?? 0) + 1,
            'getCounts()[dibatalkan] harus bertambah 1.'
        );
        $this->assertTrue(
            $afterStaffCounts['semua_aktif'] === $beforeStaffCounts['semua_aktif'],
            'Status ditolak & dibatalkan tidak boleh masuk hitungan semua_aktif.'
        );

        // 2. Staff TU getList & countList
        $listDitolak = $model->getList('ditolak', $marker, 'semua', $jurusanUnitIds);
        $this->assertTrue(
            count($listDitolak) === 1 && (int) $listDitolak[0]['id'] === $ditolakId && $model->countList('ditolak', $marker, 'semua', $jurusanUnitIds) === 1,
            'getList/countList tab ditolak harus mengembalikan tiket berstatus ditolak.'
        );

        $listDibatalkan = $model->getList('dibatalkan', $marker, 'semua', $jurusanUnitIds);
        $this->assertTrue(
            count($listDibatalkan) === 1 && (int) $listDibatalkan[0]['id'] === $dibatalkanId && $model->countList('dibatalkan', $marker, 'semua', $jurusanUnitIds) === 1,
            'getList/countList tab dibatalkan harus mengembalikan tiket berstatus dibatalkan.'
        );

        $listSemua = $model->getList('semua', $marker, 'semua', $jurusanUnitIds);
        $this->assertTrue(count($listSemua) === 2, 'getList tab semua harus memuat tiket ditolak dan dibatalkan.');

        $listAktif = $model->getList('semua_aktif', $marker, 'semua', $jurusanUnitIds);
        $this->assertTrue($listAktif === [], 'getList tab semua_aktif tidak boleh memuat tiket final.');

        // 3. Staff TU getDetail
        $detailDitolak = $model->getDetail($ditolakId, $jurusanUnitIds);
        $detailDibatalkan = $model->getDetail($dibatalkanId, $jurusanUnitIds);
        $this->assertTrue(
            $detailDitolak !== null && $detailDitolak['status'] === 'ditolak' && PermintaanDosen::isRejectedByStaff($detailDitolak),
            'getDetail harus membaca tiket ditolak dan dikenali sebagai penolakan Staff TU.'
        );
        $this->assertTrue(
            $detailDibatalkan !== null && $detailDibatalkan['status'] === 'dibatalkan' && PermintaanDosen::isCancelledByDosen($detailDibatalkan),
            'getDetail harus membaca tiket dibatalkan dan dikenali sebagai pembatalan Dosen.'
        );

        // 4. Requester (Dosen) getCountsByRequester & getListByRequester
        $afterReqCounts = $model->getCountsByRequester($lecturerId);
        $this->assertTrue(array_key_exists('dibatalkan', $afterReqCounts), 'getCountsByRequester() harus memiliki kunci dibatalkan.');
        $this->assertTrue(
            $afterReqCounts['ditolak'] === ($beforeReqCounts['ditolak'] ?? 0) + 1,
            'getCountsByRequester()[ditolak] harus bertambah 1.'
        );
        $this->assertTrue(
            $afterReqCounts['dibatalkan'] === ($beforeReqCounts['dibatalkan'] ?? 0) + 1,
            'getCountsByRequester()[dibatalkan] harus bertambah 1.'
        );
        $this->assertTrue(
            $afterReqCounts['aktif'] === $beforeReqCounts['aktif'],
            'getCountsByRequester()[aktif] tidak boleh berubah oleh tiket final.'
        );

        $reqListDitolak = $model->getListByRequester($lecturerId, 'ditolak', $marker);
        $reqDitolakIds = array_map(static fn(array $r): int => (int) $r['id'], $reqListDitolak);
        $this->assertTrue(
            $reqDitolakIds === [$ditolakId],
            'getListByRequester(ditolak) harus mengembalikan tiket ditolak saja.'
        );

        $reqListDibatalkan = $model->getListByRequester($lecturerId, 'dibatalkan', $marker);
        $reqDibatalkanIds = array_map(static fn(array $r): int => (int) $r['id'], $reqListDibatalkan);
        $this->assertTrue(
            $reqDibatalkanIds === [$dibatalkanId],
            'getListByRequester(dibatalkan) harus mengembalikan tiket dibatalkan saja.'
        );

        $reqListSemua = $model->getListByRequester($lecturerId, 'semua', $marker);
        $this->assertTrue(count($reqListSemua) === 2, 'getListByRequester(semua) harus mengembalikan seluruh 2 tiket final uji.');

        $reqListAktif = $model->getListByRequester($lecturerId, 'aktif', $marker);
        $this->assertTrue($reqListAktif === [], 'getListByRequester(aktif) tidak boleh mengembalikan tiket final.');
    }

    public function testFinalStatusGuardsProtectDitolakAndDibatalkanInModelAndDocumentWorkflow(): void {
        $fx = $this->resolveJtikFixtures();
        $jurusanUnitIds = $fx['jurusan_unit_ids'];
        $lecturerId = $fx['lecturer_id'];
        $docTypeId = $fx['doc_type_id'];

        $signerId = 4;
        $credRow = $this->db->query("SELECT user_id, pin_hash FROM user_signature_credentials WHERE user_id = {$signerId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($credRow !== false, 'Kredensial tanda tangan Kajur (user 4) harus tersedia.');
        $signerPin = password_verify('123456', (string) $credRow['pin_hash']) ? '123456' : 'password123';

        $docId = DocumentWorkflow::createSubmission(
            [
                'title'                      => 'Dokumen Uji Proteksi Final Ticket 01',
                'document_type_id'           => $docTypeId,
                'created_by'                 => 2,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => $lecturerId,
                'applicant_academic_unit_id' => $fx['jurusan_id'],
                'route_type'                 => 'pejabat',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => $signerId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            2,
            'storage/templates/nonexistent_markerless_skip_stamp.pdf',
            10000
        );
        $this->createdDocIds[] = $docId;

        $ditolakId = $this->insertTempTicket([
            'title'               => 'Tiket Final Ditolak T01',
            'document_type_id'    => $docTypeId,
            'requester_id'        => $lecturerId,
            'assigned_staff_id'   => 2,
            'status'              => 'ditolak',
            'cancel_reason'       => 'Alasan penolakan awal',
            'related_document_id' => $docId,
        ]);
        $dibatalkanId = $this->insertTempTicket([
            'title'               => 'Tiket Final Dibatalkan T01',
            'document_type_id'    => $docTypeId,
            'requester_id'        => $lecturerId,
            'assigned_staff_id'   => null,
            'status'              => 'dibatalkan',
            'cancel_reason'       => 'Alasan pembatalan awal',
            'related_document_id' => $docId,
        ]);
        $diprosesId = $this->insertTempTicket([
            'title'               => 'Tiket Aktif Diproses T01',
            'document_type_id'    => $docTypeId,
            'requester_id'        => $lecturerId,
            'assigned_staff_id'   => 2,
            'status'              => 'diproses',
            'related_document_id' => $docId,
        ]);

        // 1. Verifikasi di proses PHP terisolasi (IsolatedPhpRunner) terhadap mutasi PermintaanDosen & DocumentWorkflow::signStep
        $unitsJson = str_replace("'", "\\'", (string) json_encode($jurusanUnitIds));
        $pinLiteral = str_replace("'", "\\'", $signerPin);
        $sigHash = hash('sha256', 't01-protect-' . $docId);
        $resIsolated = IsolatedPhpRunner::run(<<<PHP
\$model = new \\App\\Models\\PermintaanDosen();
\$units = json_decode('{$unitsJson}', true);
\$d1 = \$model->getDetail({$ditolakId}, \$units);
\$d2 = \$model->getDetail({$dibatalkanId}, \$units);

\$out = [
    'd1_final'    => \\App\\Models\\PermintaanDosen::isFinalStatus(\$d1['status'] ?? null),
    'd1_active'   => \\App\\Models\\PermintaanDosen::isActiveStatus(\$d1['status'] ?? null),
    'd1_rejected' => \\App\\Models\\PermintaanDosen::isRejectedByStaff(\$d1),
    'd1_cancelled'=> \\App\\Models\\PermintaanDosen::isCancelledByDosen(\$d1),
    'd2_final'    => \\App\\Models\\PermintaanDosen::isFinalStatus(\$d2['status'] ?? null),
    'd2_active'   => \\App\\Models\\PermintaanDosen::isActiveStatus(\$d2['status'] ?? null),
    'd2_rejected' => \\App\\Models\\PermintaanDosen::isRejectedByStaff(\$d2),
    'd2_cancelled'=> \\App\\Models\\PermintaanDosen::isCancelledByDosen(\$d2),
    'link_d1'     => \$model->linkOfficialDocument({$ditolakId}, {$docId}, 'Doc', 'PGJ-1', 2, \$units),
    'link_d2'     => \$model->linkOfficialDocument({$dibatalkanId}, {$docId}, 'Doc', 'PGJ-1', 2, \$units),
    'send_d1'     => \$model->sendDirectly({$ditolakId}, ['file_name' => 'x.pdf', 'file_path' => 'x.pdf', 'file_size' => 100], 2, \$units),
    'send_d2'     => \$model->sendDirectly({$dibatalkanId}, ['file_name' => 'x.pdf', 'file_path' => 'x.pdf', 'file_size' => 100], 2, \$units),
    'reject_d1'   => \$model->rejectRequest({$ditolakId}, 'Timpa', 2, \$units),
    'reject_d2'   => \$model->rejectRequest({$dibatalkanId}, 'Timpa', 2, \$units),
];

\\App\\Services\\DocumentWorkflow::signStep(
    {$docId},
    1,
    {$signerId},
    '{$pinLiteral}',
    '{$sigHash}',
    ['ip_address' => '127.0.0.1', 'user_agent' => 'PHPUnit/T01']
);

\$out['after_sign_d1'] = \$model->getDetail({$ditolakId}, \$units);
\$out['after_sign_d2'] = \$model->getDetail({$dibatalkanId}, \$units);
\$out['after_sign_d3'] = \$model->getDetail({$diprosesId}, \$units);

echo json_encode(\$out);
PHP);
        $this->assertTrue($resIsolated['code'] === 0, 'IsolatedPhpRunner harus keluar dengan kode 0: ' . $resIsolated['stderr']);
        $decoded = json_decode(trim($resIsolated['stdout']), true);
        $this->assertTrue(is_array($decoded), 'Output JSON dari IsolatedPhpRunner harus valid: ' . $resIsolated['stdout']);
        $this->assertTrue(
            $decoded['d1_final'] === true && $decoded['d1_active'] === false
            && $decoded['d1_rejected'] === true && $decoded['d1_cancelled'] === false,
            'Tiket ditolak harus dikenali sebagai final non-aktif dan penolakan Staff TU di proses terisolasi.'
        );
        $this->assertTrue(
            $decoded['d2_final'] === true && $decoded['d2_active'] === false
            && $decoded['d2_rejected'] === false && $decoded['d2_cancelled'] === true,
            'Tiket dibatalkan harus dikenali sebagai final non-aktif dan pembatalan Dosen di proses terisolasi.'
        );
        $this->assertTrue(
            $decoded['link_d1'] === false && $decoded['link_d2'] === false
            && $decoded['send_d1'] === false && $decoded['send_d2'] === false
            && $decoded['reject_d1'] === false && $decoded['reject_d2'] === false,
            'Semua mutasi (linkOfficialDocument, sendDirectly, rejectRequest) harus ditolak pada tiket ditolak & dibatalkan.'
        );

        // 2. Verifikasi perilaku DocumentWorkflow::signStep() terhadap tiket final vs aktif yang tertaut ke dokumen yang sama
        $st1 = $this->db->query("SELECT status, cancel_reason FROM permintaan_dosen WHERE id = {$ditolakId}")->fetch(PDO::FETCH_ASSOC);
        $st2 = $this->db->query("SELECT status, cancel_reason FROM permintaan_dosen WHERE id = {$dibatalkanId}")->fetch(PDO::FETCH_ASSOC);
        $st3 = $this->db->query("SELECT status, is_sent_without_official FROM permintaan_dosen WHERE id = {$diprosesId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            $st1 !== false && $st1['status'] === 'ditolak' && $st1['cancel_reason'] === 'Alasan penolakan awal',
            'Status ditolak dan alasan awalnya tidak boleh tertimpa oleh DocumentWorkflow::signStep().'
        );
        $this->assertTrue(
            $st2 !== false && $st2['status'] === 'dibatalkan' && $st2['cancel_reason'] === 'Alasan pembatalan awal',
            'Status dibatalkan dan alasan awalnya tidak boleh tertimpa oleh DocumentWorkflow::signStep().'
        );
        $this->assertTrue(
            $st3 !== false && $st3['status'] === 'selesai' && (int) $st3['is_sent_without_official'] === 0,
            'Tiket aktif diproses pada dokumen yang sama harus tetap terselesaikan menjadi selesai oleh DocumentWorkflow::signStep().'
        );
    }
}
