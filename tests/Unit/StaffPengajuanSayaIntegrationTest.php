<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\PengajuanSayaController;
use App\Controllers\Staff\SubmissionController;
use App\Helpers\Session;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;

/**
 * Pengujian Integrasi Modul Pengajuan Saya Staff TU (Ticket 07):
 * - Paginasi server berbasis kueri basis data & preservasi filter search + atas_nama
 * - Tautan unduh resmi terautentikasi pada tab Selesai
 * - Pengisian ulang formulir ?from=<id> pada SubmissionController::create()
 */
class StaffPengajuanSayaIntegrationTest {
    private PDO $db;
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
            'testPaginationAndFilterPreservationAcrossAllTabs',
            'testCompletedTabDownloadLinkPointsToAuthenticatedEndpoint',
            'testFromResubmissionPrefillsFormAndEnforcesOwnershipAndStatus',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine()];
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function cleanup(): void {
        if (!empty($this->createdDocIds)) {
            $marks = implode(',', array_fill(0, count($this->createdDocIds), '?'));
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM document_versions WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM documents WHERE id IN ({$marks})")->execute($this->createdDocIds);
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
            $this->createdDocIds = [];
        }
    }

    /** @return array{user_id:int, unit_id:int, doc_type_id:int} */
    private function findStaffFixture(): array {
        $staff = $this->db->query("
            SELECT u.id AS user_id, st.academic_unit_id AS unit_id
            FROM users u
            JOIN staff st ON st.user_id = u.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1
            ORDER BY u.id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        if (!$staff) {
            throw new RuntimeException('Tidak ada Staff TU aktif untuk fixture pengujian.');
        }

        $docType = $this->db->query("
            SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        if (!$docType) {
            throw new RuntimeException('Tidak ada document_type aktif untuk fixture pengujian.');
        }

        return [
            'user_id'     => (int) $staff['user_id'],
            'unit_id'     => (int) $staff['unit_id'],
            'doc_type_id' => (int) $docType['id'],
        ];
    }

    private function insertTestDocument(
        int $staffUserId,
        int $unitId,
        int $docTypeId,
        string $title,
        string $status,
        string $applicantType = 'unit_internal',
        ?int $applicantUserId = null,
        ?string $notes = null
    ): int {
        $code = 'PGJ-T07-' . bin2hex(random_bytes(4));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, notes, created_at, updated_at
            ) VALUES (
                :code, :title, :dt_id, :created_by,
                :app_type, :app_uid, :app_unit,
                'pejabat', :status, 1, :notes, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'       => $code,
            'title'      => $title,
            'dt_id'      => $docTypeId,
            'created_by' => $staffUserId,
            'app_type'   => $applicantType,
            'app_uid'    => $applicantUserId,
            'app_unit'   => $unitId,
            'status'     => $status,
            'notes'      => $notes,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdDocIds[] = $id;
        return $id;
    }

    private function renderStaffTab(string $method, array $query, int $staffUserId): string {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = $query;
        $_POST = [];
        Session::set('user_id', $staffUserId);
        Session::set('role', 'staff_tu');
        $userRow = $this->db->query("SELECT * FROM users WHERE id = {$staffUserId}")->fetch(PDO::FETCH_ASSOC);
        Session::set('user', $userRow ?: ['id' => $staffUserId, 'role' => 'staff_tu', 'name' => 'Staff Test']);

        $controller = new PengajuanSayaController();
        ob_start();
        $controller->$method(new Request(), new Response());
        return (string) ob_get_clean();
    }

    public function testPaginationAndFilterPreservationAcrossAllTabs(): void {
        $fx = $this->findStaffFixture();
        $prefix = 'T07PAGE_' . bin2hex(random_bytes(3)) . '_';

        // Insert 12 dokumen dalam_proses untuk memicu halaman 2 (perPage = 10)
        for ($i = 1; $i <= 12; $i++) {
            $this->insertTestDocument(
                $fx['user_id'],
                $fx['unit_id'],
                $fx['doc_type_id'],
                $prefix . sprintf('Proses_%02d', $i),
                'in_verification',
                'unit_internal'
            );
        }

        // Halaman 1 dengan filter search & atas_nama
        $htmlP1 = $this->renderStaffTab('inProgress', [
            'search'    => $prefix,
            'atas_nama' => 'internal',
            'page'      => '1',
        ], $fx['user_id']);

        if (!str_contains($htmlP1, 'Menampilkan 10 dari 12 dokumen')) {
            throw new RuntimeException('Halaman 1 dalam-proses harus menampilkan "Menampilkan 10 dari 12 dokumen".');
        }
        if (!str_contains($htmlP1, 'page=2') || !str_contains($htmlP1, 'search=' . urlencode($prefix)) || !str_contains($htmlP1, 'atas_nama=internal')) {
            throw new RuntimeException('Tautan paginasi halaman 1 harus mempertahankan parameter page=2, search, dan atas_nama.');
        }
        if (str_contains($htmlP1, $prefix . 'Proses_01')) {
            throw new RuntimeException('Halaman 1 (ORDER BY id DESC) seharusnya tidak memuat item tertua Proses_01.');
        }

        // Halaman 2 harus memuat 2 item tertua (Proses_02, Proses_01)
        $htmlP2 = $this->renderStaffTab('inProgress', [
            'search'    => $prefix,
            'atas_nama' => 'internal',
            'page'      => '2',
        ], $fx['user_id']);

        if (!str_contains($htmlP2, 'Menampilkan 2 dari 12 dokumen')) {
            throw new RuntimeException('Halaman 2 dalam-proses harus menampilkan "Menampilkan 2 dari 12 dokumen".');
        }
        if (!str_contains($htmlP2, $prefix . 'Proses_01') || !str_contains($htmlP2, $prefix . 'Proses_02')) {
            throw new RuntimeException('Halaman 2 dalam-proses harus memuat item sisa Proses_01 dan Proses_02.');
        }

        // Uji juga tab perlu_revisi, selesai, ditarik dengan >10 item pada salah satu atau verifikasi paginasi aktif
        foreach ([
            ['revision', 'revision_needed', 'Revisi'],
            ['completed', 'signed', 'Selesai'],
            ['withdrawn', 'withdrawn', 'Ditarik'],
        ] as [$method, $dbStatus, $label]) {
            for ($i = 1; $i <= 11; $i++) {
                $this->insertTestDocument(
                    $fx['user_id'],
                    $fx['unit_id'],
                    $fx['doc_type_id'],
                    $prefix . $label . '_' . sprintf('%02d', $i),
                    $dbStatus,
                    'unit_internal'
                );
            }

            $tabHtmlP2 = $this->renderStaffTab($method, [
                'search'    => $prefix . $label,
                'atas_nama' => 'internal',
                'page'      => '2',
            ], $fx['user_id']);

            if (!str_contains($tabHtmlP2, 'Menampilkan 1 dari 11 dokumen')) {
                throw new RuntimeException("Tab {$method} halaman 2 harus menampilkan 'Menampilkan 1 dari 11 dokumen'.");
            }
            if (!str_contains($tabHtmlP2, 'page=1') || !str_contains($tabHtmlP2, 'atas_nama=internal')) {
                throw new RuntimeException("Tab {$method} halaman 2 harus mempertahankan parameter filter pada tautan paginasi.");
            }
        }
    }

    public function testCompletedTabDownloadLinkPointsToAuthenticatedEndpoint(): void {
        $fx = $this->findStaffFixture();
        $title = 'T07_Selesai_' . bin2hex(random_bytes(3));
        $docId = $this->insertTestDocument(
            $fx['user_id'],
            $fx['unit_id'],
            $fx['doc_type_id'],
            $title,
            'signed',
            'unit_internal'
        );

        $html = $this->renderStaffTab('completed', ['search' => $title], $fx['user_id']);
        $expectedHref = base_url('/documents/download/' . $docId);

        if (!str_contains($html, 'href="' . $expectedHref . '"')) {
            throw new RuntimeException("Tab Selesai harus menautkan tombol Unduh ke {$expectedHref}.");
        }
        if (preg_match('/<a[^>]+href="#"[^>]+data-tooltip="Unduh"/', $html)) {
            throw new RuntimeException('Tab Selesai tidak boleh lagi menggunakan href="#" pada tombol Unduh.');
        }

        // Verifikasi otorisasi unduhan di Document model untuk pembuat vs user tidak terautentikasi
        $docModel = new \App\Models\Document();
        if (!$docModel->staffCanAccessDocument($docId, $fx['user_id'])) {
            throw new RuntimeException('Staff TU pembuat dokumen harus diizinkan mengakses endpoint unduhan.');
        }
        if ($docModel->staffCanAccessDocument($docId, 0)) {
            throw new RuntimeException('Akses tanpa user_id valid harus ditolak.');
        }
    }

    public function testFromResubmissionPrefillsFormAndEnforcesOwnershipAndStatus(): void {
        $fx = $this->findStaffFixture();
        $staffModel = new \App\Models\StaffSubmission();
        $ctx = $staffModel->staffContext($fx['user_id']);
        if ($ctx === null) {
            throw new RuntimeException('staffContext tidak ditemukan untuk fixture Staff TU.');
        }

        $applicants = $staffModel->searchApplicants('mahasiswa', $ctx['unit_ids'], '', 1);
        if (empty($applicants)) {
            throw new RuntimeException('Tidak ada mahasiswa aktif pada unit Staff TU untuk fixture.');
        }
        $studentUserId = (int) $applicants[0]['user_id'];

        $positions = $staffModel->positionsFor($ctx['unit_ids']);
        if (empty($positions)) {
            throw new RuntimeException('Tidak ada posisi dosen pada unit Staff TU untuk fixture.');
        }
        $signerPos = $positions[0];

        $docTypes = $staffModel->documentTypes($ctx['unit_ids']);
        $targetDocTypeId = (int) ($docTypes[count($docTypes) - 1]['id'] ?? $fx['doc_type_id']);

        $revTitle = 'T07_Revisi_' . bin2hex(random_bytes(3));
        $revNotes = 'Catatan revisi T07 unik';
        $revDocId = $this->insertTestDocument(
            $fx['user_id'],
            $fx['unit_id'],
            $targetDocTypeId,
            $revTitle,
            'revision_needed',
            'mahasiswa',
            $studentUserId,
            $revNotes
        );
        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status)
            VALUES (:doc_id, 1, :uid, 'penandatangan', :role_label, 'sign', 'rejected')
        ")->execute([
            'doc_id'     => $revDocId,
            'uid'        => (int) $signerPos['holder_user_id'],
            'role_label' => (string) $signerPos['short_role'],
        ]);

        $withdrawnTitle = 'T07_Ditarik_' . bin2hex(random_bytes(3));
        $withdrawnNotes = 'Catatan ditarik T07 unik';
        $withdrawnDocId = $this->insertTestDocument(
            $fx['user_id'],
            $fx['unit_id'],
            $targetDocTypeId,
            $withdrawnTitle,
            'withdrawn',
            'unit_internal',
            null,
            $withdrawnNotes
        );
        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status)
            VALUES (:doc_id, 1, :uid, 'penandatangan', :role_label, 'sign', 'pending')
        ")->execute([
            'doc_id'     => $withdrawnDocId,
            'uid'        => (int) $signerPos['holder_user_id'],
            'role_label' => (string) $signerPos['short_role'],
        ]);

        // Dokumen berstatus signed (tidak boleh diprefill) & dokumen milik user lain (tidak boleh diprefill)
        $signedTitle = 'T07_SignedNoPrefill_' . bin2hex(random_bytes(3));
        $signedDocId = $this->insertTestDocument(
            $fx['user_id'],
            $fx['unit_id'],
            $targetDocTypeId,
            $signedTitle,
            'signed',
            'unit_internal'
        );
        $otherUser = $this->db->query("SELECT id FROM users WHERE id <> {$fx['user_id']} ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$otherUser) {
            throw new RuntimeException('Tidak ada user lain untuk fixture foreign document.');
        }
        $foreignTitle = 'T07_ForeignNoPrefill_' . bin2hex(random_bytes(3));
        $foreignDocId = $this->insertTestDocument(
            (int) $otherUser['id'],
            $fx['unit_id'],
            $targetDocTypeId,
            $foreignTitle,
            'revision_needed',
            'unit_internal'
        );

        $renderCreate = function (int $fromId) use ($fx): string {
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_GET = ['from' => (string) $fromId];
            $_POST = [];
            Session::remove('old_input');
            Session::remove('form_errors');
            Session::set('user_id', $fx['user_id']);
            Session::set('role', 'staff_tu');
            $userRow = $this->db->query("SELECT * FROM users WHERE id = {$fx['user_id']}")->fetch(PDO::FETCH_ASSOC);
            Session::set('user', $userRow ?: ['id' => $fx['user_id'], 'role' => 'staff_tu', 'name' => 'Staff Test']);

            $controller = new SubmissionController();
            ob_start();
            $controller->create(new Request(), new Response());
            return (string) ob_get_clean();
        };

        // 1. Prefill dari status revision_needed
        $htmlRev = $renderCreate($revDocId);
        $expectedStepsJson = htmlspecialchars(json_encode([['position_id' => (int) $signerPos['id'], 'action' => 'sign']]), ENT_QUOTES, 'UTF-8');
        if (!str_contains($htmlRev, 'value="' . $revTitle . '"')) {
            throw new RuntimeException('Form ?from= untuk status revision_needed harus mengisi ulang judul.');
        }
        if (!str_contains($htmlRev, $revNotes)) {
            throw new RuntimeException('Form ?from= untuk status revision_needed harus mengisi ulang catatan.');
        }
        if (!str_contains($htmlRev, 'value="mahasiswa"') || !str_contains($htmlRev, 'value="' . $studentUserId . '"')) {
            throw new RuntimeException('Form ?from= untuk status revision_needed harus mengisi ulang subjek pemohon mahasiswa.');
        }
        if (!str_contains($htmlRev, 'value="' . $targetDocTypeId . '"') || !preg_match('/<option value="' . $targetDocTypeId . '"[^>]*selected/', $htmlRev)) {
            throw new RuntimeException('Form ?from= untuk status revision_needed harus memilih jenis dokumen asal.');
        }
        if (!str_contains($htmlRev, $expectedStepsJson)) {
            throw new RuntimeException('Form ?from= untuk status revision_needed harus mengisi ulang rute persetujuan asal.');
        }

        // 2. Prefill dari status withdrawn
        $htmlWithdrawn = $renderCreate($withdrawnDocId);
        if (!str_contains($htmlWithdrawn, 'value="' . $withdrawnTitle . '"') || !str_contains($htmlWithdrawn, $withdrawnNotes)) {
            throw new RuntimeException('Form ?from= untuk status withdrawn harus mengisi ulang judul dan catatan.');
        }
        if (!str_contains($htmlWithdrawn, 'id="subjectTypeInput" value="internal"')) {
            throw new RuntimeException('Form ?from= untuk status withdrawn harus mengisi ulang subjek internal.');
        }

        // 3. Tolak prefill untuk status signed atau milik user lain
        $htmlSigned = $renderCreate($signedDocId);
        if (str_contains($htmlSigned, $signedTitle)) {
            throw new RuntimeException('Form ?from= tidak boleh mengisi ulang dokumen berstatus signed.');
        }
        $htmlForeign = $renderCreate($foreignDocId);
        if (str_contains($htmlForeign, $foreignTitle)) {
            throw new RuntimeException('Form ?from= tidak boleh mengisi ulang dokumen milik user lain.');
        }
    }
}
