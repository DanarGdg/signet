<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Submission;
use App\Services\TemplateDetailPresenter;
use App\Helpers\Session;
use App\Helpers\Flash;

class TemplateController extends Controller {
    public function index(Request $request, Response $response): void {
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);

        $search = trim((string) $request->input('search', ''));
        $category = trim((string) $request->input('category', 'semua'));

        $templateModel = new DocumentTemplate();
        $templates = $templateModel->getTemplatesForUser($academicUnitId, $search, $category);
        $documentTypes = (new DocumentType())->getActiveTypesForStudent($academicUnitId);

        $this->render('mahasiswa.templates.index', [
            'title'           => 'Template Dokumen',
            'templates'       => $templates,
            'documentTypes'   => $documentTypes,
            'currentSearch'   => $search,
            'currentCategory' => $category,
        ], 'app');
    }

    public function detail(Request $request, Response $response, string $id): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);
        $template = $templateModel->getDetailsById((int) $id, $academicUnitId);

        if (!$template) {
            Flash::set('danger', 'Template dokumen tidak ditemukan.');
            $this->redirect('/templates');
            return;
        }

        $submissionModel = new Submission();
        $docTypeId = (int) ($template['document_type_id'] ?? 1);
        $approvalRoutes = $submissionModel->getDefaultApprovalRoutes($docTypeId);
        $routeSteps = $submissionModel->getDefaultRouteStepsForDisplay($docTypeId, $template, $academicUnitId);
        $editingRules = DocumentType::resolveEditingRules($template, $approvalRoutes);
        $flowView = TemplateDetailPresenter::resolveDetailFlowPresentation($template, $routeSteps);

        $this->render('mahasiswa.templates.detail', [
            'title'          => $template['name'],
            'template'       => $template,
            'approvalRoutes' => $approvalRoutes,
            'routeSteps'     => $routeSteps,
            'editingRules'   => $editingRules,
            'flowView'       => $flowView,
        ], 'app');
    }

    public function preview(Request $request, Response $response, string $id): void {
        $this->streamTemplateFile($response, $id, true);
    }

    public function download(Request $request, Response $response, string $id): void {
        $this->streamTemplateFile($response, $id, false);
    }

    private function streamTemplateFile(Response $response, string $id, bool $inline): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);
        $template = $templateModel->getDetailsById((int) $id, $academicUnitId);

        if (!$template) {
            if ($inline) {
                $response->setStatusCode(404);
                $this->render('errors.404', [], 'none');
                return;
            }
            Flash::set('danger', 'Template tidak ditemukan.');
            $this->redirect('/templates');
            return;
        }

        $targetFilePath = resolve_stored_file_path($template['file_path'] ?? null);

        if (!$targetFilePath) {
            $response->setStatusCode(404);
            $this->render('errors.404', [], 'none');
            return;
        }

        $fileName = str_replace(['"', "\r", "\n"], '', basename($targetFilePath));
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $descriptor = DocumentTemplate::describeFileExtension($ext);
        $mimeType = $descriptor['mime_type'];
        $disposition = ($inline && $descriptor['inline_preview']) ? 'inline' : 'attachment';

        $headers = [];
        if ($disposition === 'attachment') {
            $headers[] = 'Content-Description: File Transfer';
        }
        $headers[] = 'Content-Type: ' . $mimeType;
        $headers[] = 'Content-Disposition: ' . $disposition . '; filename="' . $fileName . '"';
        $headers[] = 'Cache-Control: private, max-age=0, must-revalidate';
        if ($disposition === 'inline') {
            $headers[] = 'Pragma: public';
        }
        $headers[] = 'Content-Length: ' . filesize($targetFilePath);

        $this->emitFileResponse($targetFilePath, $headers);
    }

    protected function emitFileResponse(string $filePath, array $headers): void {
        foreach ($headers as $header) {
            header($header);
        }
        if (ob_get_level()) {
            ob_end_clean();
        }
        readfile($filePath);
        exit;
    }
}
