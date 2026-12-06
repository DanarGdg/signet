<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\AuditLog;

/**
 * ActivityLogController
 * Menangani Halaman Riwayat dan Log Aktivitas Sistem (Audit Trail) Staff TU secara Dinamis.
 * Terintegrasi penuh ke tabel audit_logs dan relasi pengguna/dokumen di signet_v2.
 */
class ActivityLogController extends Controller {
    private AuditLog $auditLogModel;

    public function __construct() {
        $this->auditLogModel = new AuditLog();
    }

    /**
     * Halaman tabel riwayat dan log aktivitas
     */
    public function index(Request $request, Response $response): void {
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

        // Ambil data agregasi jumlah baris riil dari basis data sesuai filter periode
        $counts = $this->auditLogModel->getActivityLogCounts($periode);
        $badgeCounts = $counts['badgeCounts'];
        $subfilterCountsAktivitas = $counts['subfilterCountsAktivitas'];
        $subfilterCountsAlur = $counts['subfilterCountsAlur'];

        // Ambil daftar pelaku nyata untuk dropdown filter
        $pelakuList = $this->auditLogModel->getDistinctActors();

        // Ambil data log terfilter dan terpaginasi langsung via database
        $filtered = $this->auditLogModel->getFilteredLogs([
            'tab'     => $tab,
            'subtab'  => $subtab,
            'search'  => $search,
            'periode' => $periode,
            'pelaku'  => $pelaku,
            'page'    => $page,
            'perPage' => $perPage,
        ]);

        $totalFiltered = $filtered['totalFiltered'];
        $currentPage = $filtered['currentPage'];
        $totalPages = $filtered['totalPages'];
        $paginatedLogs = $filtered['logs'];

        $offset = ($currentPage - 1) * $perPage;
        $startRow = $totalFiltered > 0 ? ($offset + 1) : 0;
        $endRow = min($offset + $perPage, $totalFiltered);

        // Identitas peran dan unit dinamis staf login
        $currentUser = auth_user();
        $unitType = $currentUser['academic_unit_type'] ?? 'prodi';
        $unitName = $currentUser['unit_name'] ?? (($unitType === 'jurusan') ? 'Teknik Informatika & Komputer' : 'Teknik Informatika');
        $roleTitle = ($unitType === 'jurusan') ? 'Admin Jurusan' : 'Admin Prodi';
        $staffRoleBadge = "{$roleTitle} {$unitName}";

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
