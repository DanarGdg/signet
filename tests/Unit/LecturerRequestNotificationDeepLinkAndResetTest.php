<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Notification;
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
 * Pengujian notifikasi dan reset tiket permintaan dosen:
 * - Resolusi deep-link Notifikasi untuk kode tiket PMT-YYYY-XXXX (serta kompatibilitas mundur REQ-/PRM-)
 * - Reset status, related_document_id, dan assigned_staff_id saat Penolakan/Penarikan Dokumen resmi tertaut
 * - Notifikasi ke Dosen pemohon beserta deep-link ke /dosen/minta-surat/{id}
 * - Penghapusan method usang PermintaanDosen::resolveTargetStaffUserIds()
 */
class LecturerRequestNotificationDeepLinkAndResetTest {
    private PDO $db;
    /** @var int[] */
    private array $cleanupDocIds = [];
    /** @var int[] */
    private array $cleanupTicketIds = [];
    /** @var int[] */
    private array $cleanupNotifIds = [];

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
            'testNotificationApiResolvesPmtAndLegacyTicketDeepLinksForStaffAndDosen',
            'testRejectLinkedOfficialDocumentResetsTicketAndNotifiesDosenWithDeepLink',
            'testWithdrawLinkedOfficialDocumentResetsTicketAndNotifiesDosenWithDeepLink',
            'testObsoleteResolveTargetStaffUserIdsMethodIsRemoved',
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
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupTicketIds = [];
        $this->cleanupNotifIds = [];
    }

    private function tearDown(): void {
        if ($this->cleanupNotifIds !== []) {
            $placeholders = implode(',', array_fill(0, count($this->cleanupNotifIds), '?'));
            $this->db->prepare("DELETE FROM notifications WHERE id IN ({$placeholders})")->execute($this->cleanupNotifIds);
            $this->cleanupNotifIds = [];
        }
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        if ($this->cleanupTicketIds !== []) {
            $placeholders = implode(',', array_fill(0, count($this->cleanupTicketIds), '?'));
            $this->db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$placeholders})")->execute($this->cleanupTicketIds);
            $this->cleanupTicketIds = [];
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(sprintf(
                '%s (expected: %s, actual: %s)',
                $message,
                var_export($expected, true),
                var_export($actual, true)
            ));
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchNotificationsViaApi(int $userId, string $role, int $limit = 30): array {
        $code = sprintf(
            "\$_SERVER['REQUEST_METHOD'] = 'GET';\n"
            . "\$_SERVER['REQUEST_URI'] = '/api/notifications?limit=%d';\n"
            . "\$_GET['limit'] = %d;\n"
            . "\$_SERVER['HTTP_ACCEPT'] = 'application/json';\n"
            . "\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';\n"
            . "\$_SESSION['user_id'] = %d;\n"
            . "\$_SESSION['role'] = %s;\n"
            . "\$_SESSION['user'] = ['id' => %d, 'role' => %s];\n"
            . "ob_start();\n"
            . "register_shutdown_function(function () {\n"
            . "    \$body = (string) ob_get_clean();\n"
            . "    echo json_encode(['status' => http_response_code(), 'body' => \$body]);\n"
            . "});\n"
            . "(new \\App\\Controllers\\NotificationController())->index(new \\Core\\Request(), new \\Core\\Response());\n",
            $limit,
            $limit,
            $userId,
            var_export($role, true),
            $userId,
            var_export($role, true)
        );

        $proc = IsolatedPhpRunner::run($code, '.tmp_t04_notif_api_');
        $env = json_decode(trim($proc['stdout']), true);
        if (!is_array($env)) {
            throw new RuntimeException('Respons API notifikasi tidak valid: ' . $proc['stdout'] . ' ' . $proc['stderr']);
        }
        $body = json_decode((string) ($env['body'] ?? ''), true);
        if (!is_array($body) || ($body['status'] ?? '') !== 'success') {
            throw new RuntimeException('API notifikasi gagal: ' . ($env['body'] ?? ''));
        }
        return is_array($body['notifications'] ?? null) ? $body['notifications'] : [];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, mixed>|null
     */
    private function findNotificationById(array $rows, int $notifId): ?array {
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $notifId) {
                return $row;
            }
        }
        return null;
    }

    private function insertTicket(
        string $requestCode,
        int $requesterId,
        string $status = 'baru',
        ?int $assignedStaffId = null,
        ?int $relatedDocumentId = null
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, requester_id, assigned_staff_id,
                target_recipient, purpose, directed_to, target_academic_unit_id,
                status, related_document_id, created_at, updated_at
            ) VALUES (
                :code, :title, 1, :req_uid, :staff_id,
                'Instansi Tujuan Uji', 'Keperluan uji deep-link notifikasi', 'Staff TU Prodi', 2,
                :status, :doc_id, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'     => $requestCode,
            'title'    => 'Tiket Uji ' . $requestCode,
            'req_uid'  => $requesterId,
            'staff_id' => $assignedStaffId,
            'status'   => $status,
            'doc_id'   => $relatedDocumentId,
        ]);
        $ticketId = (int) $stmt->fetchColumn();
        $this->cleanupTicketIds[] = $ticketId;
        return $ticketId;
    }

    public function testNotificationApiResolvesPmtAndLegacyTicketDeepLinksForStaffAndDosen(): void {
        $dosenUserId = 7;
        $staffUserId = 1002;
        $suffix = strtoupper(bin2hex(random_bytes(2)));

        $pmtCode = 'PMT-2026-' . $suffix;
        $reqCode = 'REQ-2026-' . $suffix;
        $prmCode = 'PRM-2026-' . $suffix;

        $pmtTicketId = $this->insertTicket($pmtCode, $dosenUserId, 'baru');
        $reqTicketId = $this->insertTicket($reqCode, $dosenUserId, 'baru');
        $prmTicketId = $this->insertTicket($prmCode, $dosenUserId, 'baru');

        $notifModel = new Notification();

        // 1. Staff TU: tiket baru PMT-YYYY-XXXX & legacy PRM-YYYY-XXXX tanpa document_id
        $staffPmtNotifId = $notifModel->createNotification(
            $staffUserId,
            'Permintaan Surat Baru',
            "Dosen mengajukan permintaan surat 'Tiket Uji {$pmtCode}' ({$pmtCode}).",
            null
        );
        $this->cleanupNotifIds[] = $staffPmtNotifId;

        $staffPrmNotifId = $notifModel->createNotification(
            $staffUserId,
            'Permintaan Surat Baru',
            "Dosen mengajukan permintaan surat 'Tiket Uji {$prmCode}' ({$prmCode}).",
            null
        );
        $this->cleanupNotifIds[] = $staffPrmNotifId;

        // 2. Dosen: kirim langsung PMT-, penolakan tiket PMT-, & legacy REQ- tanpa document_id
        $dosenDirectNotifId = $notifModel->createNotification(
            $dosenUserId,
            'Surat Permintaan Siap',
            "Permintaan surat 'Tiket Uji {$pmtCode}' ({$pmtCode}) telah selesai diproses oleh Staff TU.",
            null
        );
        $this->cleanupNotifIds[] = $dosenDirectNotifId;

        $dosenRejectNotifId = $notifModel->createNotification(
            $dosenUserId,
            'Tiket Permintaan Dosen Ditolak',
            "Tiket Permintaan Dosen 'Tiket Uji {$pmtCode}' ({$pmtCode}) ditolak oleh Staff TU dengan alasan: Data kurang lengkap",
            null
        );
        $this->cleanupNotifIds[] = $dosenRejectNotifId;

        $dosenReqNotifId = $notifModel->createNotification(
            $dosenUserId,
            'Surat Permintaan Siap',
            "Permintaan surat 'Tiket Uji {$reqCode}' ({$reqCode}) telah selesai diproses oleh Staff TU.",
            null
        );
        $this->cleanupNotifIds[] = $dosenReqNotifId;

        // Verifikasi API Staff TU
        $staffNotifs = $this->fetchNotificationsViaApi($staffUserId, 'staff_tu');
        $staffPmtRow = $this->findNotificationById($staffNotifs, $staffPmtNotifId);
        $this->assertTrue($staffPmtRow !== null, 'Notifikasi Staff TU PMT- harus ditemukan di API.');
        $this->assertTrue(
            str_ends_with((string) ($staffPmtRow['target_url'] ?? ''), '/staff/permintaan-dosen/' . $pmtTicketId),
            'Notifikasi tiket baru PMT- untuk Staff TU harus mengarah ke /staff/permintaan-dosen/' . $pmtTicketId
            . ', didapat: ' . var_export($staffPmtRow['target_url'] ?? null, true)
        );

        $staffPrmRow = $this->findNotificationById($staffNotifs, $staffPrmNotifId);
        $this->assertTrue($staffPrmRow !== null, 'Notifikasi Staff TU PRM- harus ditemukan di API.');
        $this->assertTrue(
            str_ends_with((string) ($staffPrmRow['target_url'] ?? ''), '/staff/permintaan-dosen/' . $prmTicketId),
            'Kompatibilitas mundur PRM- untuk Staff TU harus mengarah ke /staff/permintaan-dosen/' . $prmTicketId
            . ', didapat: ' . var_export($staffPrmRow['target_url'] ?? null, true)
        );

        // Verifikasi API Dosen
        $dosenNotifs = $this->fetchNotificationsViaApi($dosenUserId, 'dosen');
        $dosenDirectRow = $this->findNotificationById($dosenNotifs, $dosenDirectNotifId);
        $this->assertTrue($dosenDirectRow !== null, 'Notifikasi kirim langsung PMT- untuk Dosen harus ditemukan di API.');
        $this->assertTrue(
            str_ends_with((string) ($dosenDirectRow['target_url'] ?? ''), '/dosen/minta-surat/' . $pmtTicketId),
            'Notifikasi kirim langsung PMT- untuk Dosen harus mengarah ke /dosen/minta-surat/' . $pmtTicketId
            . ', didapat: ' . var_export($dosenDirectRow['target_url'] ?? null, true)
        );

        $dosenRejectRow = $this->findNotificationById($dosenNotifs, $dosenRejectNotifId);
        $this->assertTrue($dosenRejectRow !== null, 'Notifikasi penolakan tiket PMT- untuk Dosen harus ditemukan di API.');
        $this->assertTrue(
            str_ends_with((string) ($dosenRejectRow['target_url'] ?? ''), '/dosen/minta-surat/' . $pmtTicketId),
            'Notifikasi penolakan tiket PMT- untuk Dosen harus mengarah ke /dosen/minta-surat/' . $pmtTicketId
            . ', didapat: ' . var_export($dosenRejectRow['target_url'] ?? null, true)
        );

        $dosenReqRow = $this->findNotificationById($dosenNotifs, $dosenReqNotifId);
        $this->assertTrue($dosenReqRow !== null, 'Notifikasi legacy REQ- untuk Dosen harus ditemukan di API.');
        $this->assertTrue(
            str_ends_with((string) ($dosenReqRow['target_url'] ?? ''), '/dosen/minta-surat/' . $reqTicketId),
            'Kompatibilitas mundur REQ- untuk Dosen harus mengarah ke /dosen/minta-surat/' . $reqTicketId
            . ', didapat: ' . var_export($dosenReqRow['target_url'] ?? null, true)
        );
    }

    private function createLinkedOfficialDocument(int $staffUserId, int $dosenUserId, int $verifierUserId, int $signerUserId, string $suffix): int {
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => 'PGJ-T04-' . $suffix,
                'title'                      => 'Surat Resmi Uji Ticket 04 ' . $suffix,
                'document_type_id'           => 2,
                'created_by'                 => $staffUserId,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => $dosenUserId,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => $verifierUserId,
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => $signerUserId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            $staffUserId,
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            3146
        );
        $this->cleanupDocIds[] = $docId;
        return $docId;
    }

    public function testRejectLinkedOfficialDocumentResetsTicketAndNotifiesDosenWithDeepLink(): void {
        $staffUserId = 1002;
        $dosenUserId = 7;
        $verifierUserId = 3;
        $signerUserId = 4;
        $suffix = strtoupper(bin2hex(random_bytes(2)));

        $docId = $this->createLinkedOfficialDocument($staffUserId, $dosenUserId, $verifierUserId, $signerUserId, 'REJ-' . $suffix);
        $pmtCode = 'PMT-2026-R' . $suffix;
        $ticketId = $this->insertTicket($pmtCode, $dosenUserId, 'diproses', $staffUserId, $docId);

        $ok = DocumentWorkflow::rejectDocument($docId, $verifierUserId, 'Format surat perlu diperbaiki', 1);
        $this->assertTrue($ok, 'DocumentWorkflow::rejectDocument() harus mengembalikan true.');

        // 1. Tiket kembali ke baru dengan related_document_id = NULL dan assigned_staff_id = NULL
        $ticketRow = $this->db->query("
            SELECT status, related_document_id, assigned_staff_id
            FROM permintaan_dosen
            WHERE id = {$ticketId}
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('baru', (string) ($ticketRow['status'] ?? ''), 'Status tiket harus kembali ke baru saat dokumen ditolak.');
        $this->assertSame(null, $ticketRow['related_document_id'], 'related_document_id harus dikosongkan (NULL) saat dokumen ditolak.');
        $this->assertSame(null, $ticketRow['assigned_staff_id'], 'assigned_staff_id harus dikosongkan (NULL) saat dokumen ditolak.');

        // 2. Staff TU pembuat tetap menerima notifikasi penolakan
        $staffNotifCount = (int) $this->db->query("
            SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = {$staffUserId}
        ")->fetchColumn();
        $this->assertSame(1, $staffNotifCount, 'Staff TU pembuat dokumen harus tetap menerima 1 notifikasi penolakan.');

        // 3. Dosen pemohon menerima tepat 1 notifikasi yang memuat kode PMT- dan keterangan tindak lanjut ulang Staff TU
        $dosenNotifRows = $this->db->query("
            SELECT id, title, message, document_id
            FROM notifications
            WHERE document_id = {$docId} AND user_id = {$dosenUserId}
            ORDER BY id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(1, count($dosenNotifRows), 'Dosen pemohon harus menerima tepat 1 notifikasi penolakan untuk dokumen bertiket.');
        $dosenNotifId = (int) $dosenNotifRows[0]['id'];
        $dosenMsg = (string) ($dosenNotifRows[0]['message'] ?? '');
        $this->assertTrue(
            str_contains($dosenMsg, $pmtCode),
            "Pesan notifikasi Dosen saat dokumen ditolak harus memuat kode tiket {$pmtCode}, didapat: {$dosenMsg}"
        );
        $this->assertTrue(
            stripos($dosenMsg, 'Staff TU') !== false && stripos($dosenMsg, 'menindaklanjuti ulang') !== false,
            "Pesan notifikasi Dosen harus menjelaskan bahwa Staff TU akan menindaklanjuti ulang tiket, didapat: {$dosenMsg}"
        );

        // 4. Deep-link API notifikasi Dosen mengarah ke /dosen/minta-surat/{id}, bukan /dosen/riwayat
        $apiNotifs = $this->fetchNotificationsViaApi($dosenUserId, 'dosen');
        $apiRow = $this->findNotificationById($apiNotifs, $dosenNotifId);
        $this->assertTrue($apiRow !== null, 'Notifikasi penolakan tiket harus muncul pada API notifikasi Dosen.');
        $targetUrl = (string) ($apiRow['target_url'] ?? '');
        $this->assertTrue(
            str_ends_with($targetUrl, '/dosen/minta-surat/' . $ticketId) && !str_contains($targetUrl, '/dosen/riwayat'),
            "Deep-link notifikasi penolakan dokumen bertiket harus mengarah ke /dosen/minta-surat/{$ticketId}, didapat: {$targetUrl}"
        );
    }

    public function testWithdrawLinkedOfficialDocumentResetsTicketAndNotifiesDosenWithDeepLink(): void {
        $staffUserId = 1002;
        $dosenUserId = 7;
        $verifierUserId = 3;
        $signerUserId = 4;
        $suffix = strtoupper(bin2hex(random_bytes(2)));

        $docId = $this->createLinkedOfficialDocument($staffUserId, $dosenUserId, $verifierUserId, $signerUserId, 'WD-' . $suffix);
        $pmtCode = 'PMT-2026-W' . $suffix;
        $ticketId = $this->insertTicket($pmtCode, $dosenUserId, 'diproses', $staffUserId, $docId);

        $ok = DocumentWorkflow::withdraw($docId, $staffUserId, 'Draf ditarik untuk perbaikan lampiran');
        $this->assertTrue($ok, 'DocumentWorkflow::withdraw() harus mengembalikan true.');

        // 1. Tiket kembali ke baru dengan related_document_id = NULL dan assigned_staff_id = NULL
        $ticketRow = $this->db->query("
            SELECT status, related_document_id, assigned_staff_id
            FROM permintaan_dosen
            WHERE id = {$ticketId}
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('baru', (string) ($ticketRow['status'] ?? ''), 'Status tiket harus kembali ke baru saat dokumen ditarik.');
        $this->assertSame(null, $ticketRow['related_document_id'], 'related_document_id harus dikosongkan (NULL) saat dokumen ditarik.');
        $this->assertSame(null, $ticketRow['assigned_staff_id'], 'assigned_staff_id harus dikosongkan (NULL) saat dokumen ditarik.');

        // 2. Dosen pemohon menerima notifikasi yang memuat kode PMT- dan keterangan tindak lanjut ulang Staff TU
        $dosenNotifRows = $this->db->query("
            SELECT id, title, message, document_id
            FROM notifications
            WHERE document_id = {$docId} AND user_id = {$dosenUserId}
            ORDER BY id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(1, count($dosenNotifRows), 'Dosen pemohon harus menerima 1 notifikasi penarikan untuk dokumen bertiket.');
        $dosenNotifId = (int) $dosenNotifRows[0]['id'];
        $dosenMsg = (string) ($dosenNotifRows[0]['message'] ?? '');
        $this->assertTrue(
            str_contains($dosenMsg, $pmtCode),
            "Pesan notifikasi Dosen saat dokumen ditarik harus memuat kode tiket {$pmtCode}, didapat: {$dosenMsg}"
        );
        $this->assertTrue(
            stripos($dosenMsg, 'Staff TU') !== false && stripos($dosenMsg, 'menindaklanjuti ulang') !== false,
            "Pesan notifikasi Dosen saat dokumen ditarik harus menjelaskan bahwa Staff TU akan menindaklanjuti ulang tiket, didapat: {$dosenMsg}"
        );

        // 3. Deep-link API notifikasi Dosen mengarah ke /dosen/minta-surat/{id}, bukan /dosen/riwayat
        $apiNotifs = $this->fetchNotificationsViaApi($dosenUserId, 'dosen');
        $apiRow = $this->findNotificationById($apiNotifs, $dosenNotifId);
        $this->assertTrue($apiRow !== null, 'Notifikasi penarikan tiket harus muncul pada API notifikasi Dosen.');
        $targetUrl = (string) ($apiRow['target_url'] ?? '');
        $this->assertTrue(
            str_ends_with($targetUrl, '/dosen/minta-surat/' . $ticketId) && !str_contains($targetUrl, '/dosen/riwayat'),
            "Deep-link notifikasi penarikan dokumen bertiket harus mengarah ke /dosen/minta-surat/{$ticketId}, didapat: {$targetUrl}"
        );
    }

    public function testObsoleteResolveTargetStaffUserIdsMethodIsRemoved(): void {
        $ref = new \ReflectionClass(\App\Models\PermintaanDosen::class);
        $this->assertTrue(
            !$ref->hasMethod('resolveTargetStaffUserIds'),
            'Method usang PermintaanDosen::resolveTargetStaffUserIds() harus sudah dihapus.'
        );
    }
}
