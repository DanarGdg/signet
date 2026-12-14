<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Submission;
use App\Services\TemplateDetailPresenter;
use Core\Controller;
use Core\Request;
use Core\Response;

class TemplateController extends Controller {
    private function resolveCurrentRole(array $user): string {
        $role = strtolower(trim((string) (Session::get('role') ?: ($user['role'] ?? 'mahasiswa'))));
        return $role !== '' ? $role : 'mahasiswa';
    }

    private function resolveLayoutForRole(string $role): string {
        return match ($role) {
            'master_admin' => 'admin',
            'staff_tu'     => 'staff',
            'dosen'        => 'dosen',
            default        => 'app',
        };
    }

    /**
     * Master Admin melihat seluruh unit (null); peran lain sesuai unit/jurusannya tanpa fallback hardcoded unit 2.
     */
    private function resolveScopedAcademicUnitId(string $role, array $user): ?int {
        if ($role === 'master_admin') {
            return null;
        }

        $rawUnit = Session::get('academic_unit_id');
        if ($rawUnit === null || $rawUnit === '') {
            $rawUnit = $user['academic_unit_id'] ?? 0;
        }

        return max(0, (int) $rawUnit);
    }

    public function index(Request $request, Response $response): void {
        $user = Session::get('user') ?? [];
        $role = $this->resolveCurrentRole($user);
        $layout = $this->resolveLayoutForRole($role);
        $scopedUnitId = $this->resolveScopedAcademicUnitId($role, $user);

        $search = trim((string) $request->input('search', ''));
        $category = trim((string) $request->input('category', 'semua'));

        $templateModel = new DocumentTemplate();
        $allUnitTemplates = [];
        try {
            $allUnitTemplates = $templateModel->getTemplatesForUser($scopedUnitId, null, null);
        } catch (\Throwable $e) {
            $allUnitTemplates = [];
        }

        // Terapkan filter kategori berdasarkan category_badge & pencarian sinkron
        $filtered = [];
        $searchLower = strtolower($search);
        $catLower = strtolower($category);

        foreach ($allUnitTemplates as $item) {
            $badgeLower = strtolower((string) ($item['category_badge'] ?? $item['category_label'] ?? $item['type_category'] ?? ''));
            if ($catLower !== 'semua' && $catLower !== '') {
                if ($badgeLower !== $catLower && !str_contains($badgeLower, $catLower)) {
                    continue;
                }
            }

            if ($searchLower !== '') {
                $nameLower = strtolower((string) ($item['name'] ?? ''));
                $descLower = strtolower((string) ($item['description'] ?? ''));
                if (
                    !str_contains($nameLower, $searchLower)
                    && !str_contains($descLower, $searchLower)
                    && !str_contains($badgeLower, $searchLower)
                ) {
                    continue;
                }
            }

            $filtered[] = $item;
        }

        $documentTypes = [];
        try {
            $docTypeModel = new DocumentType();
            if ($scopedUnitId === null) {
                $documentTypes = $docTypeModel->getActiveTypes();
            } elseif ($scopedUnitId > 0) {
                $documentTypes = $docTypeModel->getActiveTypesForStudent($scopedUnitId);
            }
        } catch (\Throwable $e) {
            $documentTypes = [];
        }

        $this->render('mahasiswa.templates.index', [
            'title'           => 'Template Dokumen',
            'templates'       => $filtered,
            'totalTemplates'  => count($allUnitTemplates),
            'documentTypes'   => $documentTypes,
            'currentSearch'   => $search,
            'currentCategory' => $category,
        ], $layout);
    }

    public function detail(Request $request, Response $response, string $id): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user') ?? [];
        $role = $this->resolveCurrentRole($user);
        $layout = $this->resolveLayoutForRole($role);
        $scopedUnitId = $this->resolveScopedAcademicUnitId($role, $user);

        $template = null;
        try {
            $template = $templateModel->getDetailsById((int) $id, $scopedUnitId, true);
        } catch (\Throwable $e) {
            $template = null;
        }

        if (!$template) {
            Flash::set('danger', 'Template dokumen tidak ditemukan.');
            $this->redirect('/templates');
            return;
        }

        $submissionModel = new Submission();
        $docTypeId = (int) ($template['document_type_id'] ?? 1);
        $displayUnitId = $scopedUnitId ?? (!empty($template['academic_unit_id']) ? (int) $template['academic_unit_id'] : null);
        $approvalRoutes = $submissionModel->getDefaultApprovalRoutes($docTypeId);
        $routeSteps = $submissionModel->getDefaultRouteStepsForDisplay($docTypeId, $template, $displayUnitId);
        $editingRules = DocumentType::resolveEditingRules($template, $approvalRoutes);
        $flowView = TemplateDetailPresenter::resolveDetailFlowPresentation($template, $routeSteps);

        $this->render('mahasiswa.templates.detail', [
            'title'             => $template['name'],
            'breadcrumbs'       => [
                ['label' => 'Template Dokumen', 'url' => '/templates'],
                ['label' => (string) $template['name']],
            ],
            'template'          => $template,
            'approvalRoutes'    => $approvalRoutes,
            'routeSteps'        => $routeSteps,
            'editingRules'      => $editingRules,
            'flowView'          => $flowView,
            'canSubmitDocument' => ($role === 'mahasiswa'),
        ], $layout);
    }

    public function preview(Request $request, Response $response, string $id): void {
        $this->streamTemplateFile($response, $id, true);
    }

    public function download(Request $request, Response $response, string $id): void {
        $requestedFormat = strtolower(trim((string) $request->input('format', '')));
        $this->streamTemplateFile($response, $id, false, $requestedFormat);
    }

    private function streamTemplateFile(Response $response, string $id, bool $inline, string $requestedFormat = ''): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user') ?? [];
        $role = $this->resolveCurrentRole($user);
        $scopedUnitId = $this->resolveScopedAcademicUnitId($role, $user);

        $template = null;
        try {
            $template = $templateModel->getDetailsById((int) $id, $scopedUnitId, true);
        } catch (\Throwable $e) {
            $template = null;
        }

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

        $previewPdfPath = trim((string) ($template['preview_pdf_path'] ?? ''));
        $primaryPath = trim((string) ($template['file_path'] ?? ''));
        $targetFilePath = null;

        if ($inline || $requestedFormat === 'pdf') {
            if ($previewPdfPath !== '') {
                $resolvedPreview = resolve_stored_file_path($previewPdfPath);
                if ($resolvedPreview !== null && strtolower(pathinfo($resolvedPreview, PATHINFO_EXTENSION)) === 'pdf') {
                    $targetFilePath = $resolvedPreview;
                }
            }
        }

        if ($targetFilePath === null) {
            $targetFilePath = resolve_stored_file_path($primaryPath !== '' ? $primaryPath : null);
        }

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
