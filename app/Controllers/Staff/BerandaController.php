<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Session;
use App\Models\User;
use App\Models\Document;
use App\Models\StaffSubmission;

class BerandaController extends Controller {
    private Document $documentModel;
    private User $userModel;
    private StaffSubmission $staffSubmissionModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->userModel = new User();
        $this->staffSubmissionModel = new StaffSubmission();
    }

    public function index(Request $request, Response $response): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user') ?? [];

        $ctx = $this->staffSubmissionModel->staffContext($userId);
        $unitId = (int) ($ctx['unit_id'] ?? ($user['academic_unit_id'] ?? 2));
        $unitType = (string) ($ctx['unit_type'] ?? ($user['academic_unit_type'] ?? 'prodi'));
        $unitName = (string) ($ctx['unit_name'] ?? ($user['unit_name'] ?? 'Teknik Informatika'));
        $staffName = (string) ($ctx['name'] ?? ($user['name'] ?? ''));

        if ($staffName !== '') {
            $user['name'] = $staffName;
        }
        $user['unit_id'] = $unitId;
        $user['unit_name'] = $unitName;
        $user['academic_unit_type'] = $unitType;

        $dashboardStats = $this->documentModel->getStaffDashboardStats($unitId, $unitType);
        $oldestDocuments = $this->documentModel->getOldestStaffQueueDocuments($unitId, $unitType, 5);

        $stats = [
            ['label' => 'Perlu Diperiksa', 'value' => $dashboardStats['count_checking_staff'], 'icon' => 'icon_clipboard_info.svg'],
            ['label' => 'Menunggu Pejabat', 'value' => $dashboardStats['count_waiting_signature'], 'icon' => 'icon_sign_badge.svg'],
            ['label' => 'Pengajuan dalam Proses', 'value' => $dashboardStats['count_in_process'], 'icon' => 'icon_flow_route.svg'],
            ['label' => 'Permintaan Dosen', 'value' => $dashboardStats['count_new_lecturer_requests'], 'icon' => 'icon_user.svg'],
        ];

        $quickActions = [
            [
                'href'  => base_url('/staff/queue/needs-review'),
                'icon'  => 'icon_clipboard_info.svg',
                'text'  => 'Saya ingin memeriksa dokumen yang masuk',
                'count' => $dashboardStats['count_checking_staff'],
            ],
            [
                'href'  => base_url('/staff/lecturer-requests'),
                'icon'  => 'icon_rules_edit.svg',
                'text'  => 'Saya ingin memproses permintaan dosen',
                'count' => $dashboardStats['count_new_lecturer_requests'],
            ],
            [
                'href'  => base_url('/staff/submissions/create'),
                'icon'  => 'icon_cta_ajukan.svg',
                'text'  => 'Saya ingin mengajukan dokumen untuk ditandatangani',
                'count' => null,
                'subtext'      => 'atau ajukan banyak sekaligus',
                'subtext_href' => base_url('/staff/batch'),
            ],
        ];

        $banners = [];
        if ($dashboardStats['count_waiting_over_2_days'] > 0) {
            $banners[] = [
                'icon'      => 'figma_banner_warn.svg',
                'text'      => $dashboardStats['count_waiting_over_2_days'] . ' dokumen sudah menunggu lebih dari 2 hari.',
                'link'      => base_url('/staff/queue/needs-review?sort=oldest'),
                'link_text' => 'Lihat dokumen terlama',
            ];
        }

        $this->render('staff.beranda.index', [
            'title'           => 'Beranda',
            'user'            => $user,
            'stats'           => $stats,
            'quickActions'    => $quickActions,
            'banners'         => $banners,
            'oldestDocuments' => $oldestDocuments,
        ], 'staff');
    }
}

