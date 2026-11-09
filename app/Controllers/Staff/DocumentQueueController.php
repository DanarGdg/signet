<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\AcademicUnit;
use App\Models\User;
use App\Helpers\Session;

class DocumentQueueController extends Controller {
    private Document $documentModel;
    private DocumentType $documentTypeModel;
    private AcademicUnit $academicUnitModel;
    private User $userModel;

    public function __construct() {
        $this->documentModel = new Document();
        $this->documentTypeModel = new DocumentType();
        $this->academicUnitModel = new AcademicUnit();
        $this->userModel = new User();
    }

    /**
     * Default index: redirect atau tampilkan tab needs_review
     */
    public function index(Request $request, Response $response): void {
        $this->renderQueue('needs_review', $request);
    }

    public function needsReview(Request $request, Response $response): void {
        $this->renderQueue('needs_review', $request);
    }

    public function inProgress(Request $request, Response $response): void {
        $this->renderQueue('in_progress', $request);
    }

    public function completed(Request $request, Response $response): void {
        $this->renderQueue('completed', $request);
    }

    public function rejected(Request $request, Response $response): void {
        $this->renderQueue('rejected', $request);
    }

    /**
     * Render antrean dokumen berdasarkan tab aktif
     */
    private function renderQueue(string $tab, Request $request): void {
        $userId = (int) Session::get('user_id');
        $user = $this->userModel->find($userId) ?? Session::get('user');

        $unitId = (int) ($user['academic_unit_id'] ?? 1);
        $academicUnit = $this->academicUnitModel->find($unitId);
        $unitType = (string) ($academicUnit['type'] ?? 'prodi'); // 'prodi' atau 'jurusan'

        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('type') ? (int) $request->input('type') : null;

        // Ambil data antrean dan counts
        $documents = $this->documentModel->getStaffQueue($unitId, $unitType, $tab, $search, $typeId);
        $counts = $this->documentModel->getStaffQueueCounts($unitId, $unitType);
        $documentTypes = $this->documentTypeModel->getActiveTypes();

        $this->render('staff.document-queue.index', [
            'title'         => 'Antrean Dokumen',
            'user'          => $user,
            'academicUnit'  => $academicUnit,
            'unitType'      => $unitType,
            'tab'           => $tab,
            'documents'     => $documents,
            'counts'        => $counts,
            'documentTypes' => $documentTypes,
            'search'        => $search,
            'typeId'        => $typeId,
        ], 'staff');
    }
}
