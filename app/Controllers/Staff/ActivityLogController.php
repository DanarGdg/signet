<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Models\AuditLog;
use App\Models\StaffSubmission;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * ActivityLogController
 * Menangani Halaman Riwayat dan Log Aktivitas Sistem (Audit Trail) Staff TU secara Dinamis.
 * Terintegrasi penuh ke tabel audit_logs dan relasi pengguna/dokumen di signet_v2.
 */
class ActivityLogController extends Controller {
    private AuditLog $auditLogModel;
    private StaffSubmission $staffSubmissionModel;

    public function __construct() {
        $this->auditLogModel = new AuditLog();
        $this->staffSubmissionModel = new StaffSubmission();
    }

    /**
     * Halaman tabel riwayat dan log aktivitas
     */
    public function index(Request $request, Response $response): void {
        $currentUser = $this->requireAuthenticatedRole($request, $response, 'staff_tu');
        if ($currentUser === null) {
            return;
        }

        $viewerUserId = (int) ($currentUser['id'] ?? 0);
        $ctx = $this->staffSubmissionModel->staffContext($viewerUserId);
        $unitScope = [
            'unit_id'        => (int) ($ctx['unit_id'] ?? 0),
            'unit_type'      => (string) ($ctx['unit_type'] ?? 'prodi'),
            'jurusan_id'     => (int) ($ctx['jurusan_id'] ?? 0),
            'viewer_user_id' => $viewerUserId,
        ];

        $tab = (string)$request->get('tab', 'aktivitas');
        if (!in_array($tab, ['aktivitas', 'alur', 'dosen', 'pengaturan'], true)) {
            $tab = 'aktivitas';
        }

        $subtab = (string)$request->get('subtab', '');
        if ($tab === 'aktivitas' && empty($subtab)) {
            $subtab = 'semua';
        } elseif ($tab === 'alur' && empty($subtab)) {
            $subtab = 'per_dokumen';
        }

        $search = trim((string)$request->get('q', ''));
        $periode = (string)$request->get('periode', '30');
        $pelaku = (string)$request->get('pelaku', 'all');
        $prodi = (string)$request->get('prodi', 'all');
        $page = max(1, (int)$request->get('page', 1));
        $perPage = 7;

        // Ambil data agregasi jumlah baris riil dari basis data sesuai cakupan unit, peran, dan filter periode
        $counts = $this->auditLogModel->getActivityLogCounts($unitScope, $periode);
        $badgeCounts = $counts['badgeCounts'];
        $subfilterCountsAktivitas = $counts['subfilterCountsAktivitas'];
        $subfilterCountsAlur = $counts['subfilterCountsAlur'];

        // Ambil daftar pelaku nyata dalam cakupan untuk dropdown filter
        $pelakuList = $this->auditLogModel->getDistinctActors($unitScope);

        // Ambil data log terfilter dan terpaginasi langsung via database
        $filtered = $this->auditLogModel->getFilteredLogs([
            'tab'       => $tab,
            'subtab'    => $subtab,
            'search'    => $search,
            'periode'   => $periode,
            'pelaku'    => $pelaku,
            'page'      => $page,
            'perPage'   => $perPage,
            'unitScope' => $unitScope,
        ]);

        $totalFiltered = $filtered['totalFiltered'];
        $currentPage = $filtered['currentPage'];
        $totalPages = $filtered['totalPages'];
        $paginatedLogs = $filtered['logs'];

        $offset = ($currentPage - 1) * $perPage;
        $startRow = $totalFiltered > 0 ? ($offset + 1) : 0;
        $endRow = min($offset + $perPage, $totalFiltered);

        // Identitas peran dan unit dinamis staf login (tanpa fallback unit hardcoded)
        $unitType = (string) ($ctx['unit_type'] ?? ($currentUser['academic_unit_type'] ?? 'prodi'));
        $unitName = trim((string) ($ctx['unit_name'] ?? ($currentUser['unit_name'] ?? '')));
        $staffProfile = [
            'role' => 'staff_tu',
            'academic_unit_type' => $unitType,
            'service_category' => $currentUser['service_category'] ?? $currentUser['staff_service_category'] ?? null,
        ];
        $roleTitle = \App\Models\User::resolveStaffCategory($staffProfile) ?? \App\Models\User::STAFF_CATEGORY_PRODI;
        $staffRoleBadge = $unitName !== '' ? "{$roleTitle} {$unitName}" : $roleTitle;

        $this->render('staff.activity-logs.index', [
            'title'                    => 'Riwayat dan Log',
            'stylesheets'              => ['css/activity-logs.css'],
            'tab'                      => $tab,
            'subtab'                   => $subtab,
            'search'                   => $search,
            'periode'                  => $periode,
            'pelaku'                   => $pelaku,
            'prodi'                    => $prodi,
            'badgeCounts'              => $badgeCounts,
            'subfilterCountsAktivitas' => $subfilterCountsAktivitas,
            'subfilterCountsAlur'      => $subfilterCountsAlur,
            'logs'                     => $paginatedLogs,
            'totalFiltered'            => $totalFiltered,
            'currentPage'              => $currentPage,
            'totalPages'               => $totalPages,
            'perPage'                  => $perPage,
            'startRow'                 => $startRow,
            'endRow'                   => $endRow,
            'staffRoleBadge'           => $staffRoleBadge,
            'unitName'                 => $unitName,
            'pelakuList'               => $pelakuList,
        ], 'staff');
    }
}
