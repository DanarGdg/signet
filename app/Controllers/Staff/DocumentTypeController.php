<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentType;
use App\Models\DocumentTemplate;
use App\Helpers\Flash;

/**
 * Controller untuk Staff TU:
 * Menangani Master Data Jenis Dokumen secara permanen di database MySQL signet_v2.
 * Sesuai Desain Figma Wrapper #277:1250, #244:2, & #255:1344, ADR 0003, dan ADR 0008.
 */
class DocumentTypeController extends Controller {

    /**
     * Memeriksa hak akses: Hanya Staff TU yang boleh mengakses.
     */
    private function checkAccess(): void {
        $user = auth_user();
        if (($user['role'] ?? '') !== 'staff_tu') {
            Flash::set('danger', 'Akses ditolak: Menu Jenis Dokumen hanya dapat diakses oleh Staff TU.');
            $this->redirect('/staff/dashboard');
            exit;
        }
    }

    /**
     * Daftar master jenis dokumen (Figma #277:1250 & #244:2)
     */
    public function index(Request $request, Response $response): void {
        $this->checkAccess();

        $search = $request->input('search');
        $category = $request->input('category');
        $status = $request->input('status', 'all');

        $typeModel = new DocumentType();
        if ($request->input('empty') === '1' || $status === 'empty') {
            $types = [];
            $counts = ['total' => 0, 'active' => 0, 'inactive' => 0];
        } else {
            $types = $typeModel->getStaffDocumentTypes($search, $category, $status);
            $counts = $typeModel->getStaffCounts($search, $category);
        }

        $this->render('staff.document-types.index', [
            'title'         => 'Jenis Dokumen',
            'breadcrumbs'   => ['Jenis Dokumen' => null],
            'types'         => $types,
            'search'        => $search,
            'category'      => $category ?? 'Semua',
            'status'        => $status,
            'totalCount'    => $counts['total'],
            'activeCount'   => $counts['active'],
            'inactiveCount' => $counts['inactive'],
        ], 'staff');
    }

    /**
     * Form tambah jenis dokumen baru (Figma #255:1344)
     */
    public function create(Request $request, Response $response): void {
        $this->checkAccess();

        $this->render('staff.document-types.create', [
            'title'       => 'Tambah Jenis Dokumen',
            'breadcrumbs' => [
                ['label' => 'Jenis Dokumen', 'url' => '/staff/document-types'],
                ['label' => 'Tambah jenis Dokumen', 'url' => null],
            ],
        ], 'staff');
    }

    /**
     * Simpan jenis dokumen baru permanen di database MySQL.
     */
    public function store(Request $request, Response $response): void {
        $this->checkAccess();

        $name = trim((string) $request->input('name', ''));
        $category = trim((string) $request->input('category', 'Magang'));
        $description = trim((string) $request->input('description', ''));
        $examiner = trim((string) $request->input('examiner', 'Admin Prodi'));
        $flowDest = trim((string) $request->input('flow_destination', 'tu'));

        if (empty($name)) {
            Flash::set('danger', 'Nama jenis dokumen wajib diisi.');
            $this->redirect('/staff/document-types/create');
            return;
        }

        $user = auth_user();
        $unitId = isset($user['academic_unit_id']) ? (int) $user['academic_unit_id'] : 1;

        $typeModel = new DocumentType();
        $newId = $typeModel->createType([
            'name'             => $name,
            'category'         => $category,
            'description'      => $description,
            'examiner'         => $examiner,
            'flow_destination' => $flowDest,
            'academic_unit_id' => $unitId,
        ]);

        // Jika ada berkas template awal yang diunggah
        if (!empty($_FILES['template_file']['tmp_name']) && is_uploaded_file($_FILES['template_file']['tmp_name'])) {
            $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
            $origName = basename((string) $_FILES['template_file']['name']);
            $fileName = $origName ?: ('template-' . $slug . '-v1.0.docx');
            $uploadDir = __DIR__ . '/../../../public/storage/templates';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $targetPath = $uploadDir . '/' . $fileName;
            move_uploaded_file($_FILES['template_file']['tmp_name'], $targetPath);
            $fileSizeKb = (int) ceil(filesize($targetPath) / 1024);

            $tmplModel = new DocumentTemplate();
            $tmplModel->createTemplate([
                'document_type_id' => $newId,
                'academic_unit_id' => $unitId,
                'name'             => $name,
                'description'      => $description,
                'file_path'        => 'storage/templates/' . $fileName,
                'file_name'        => $fileName,
                'file_size_kb'     => $fileSizeKb ?: 45,
                'uploaded_by'      => (int) ($user['id'] ?? 1),
            ]);
        }

        Flash::set('success', 'Jenis dokumen "' . $name . '" berhasil ditambahkan.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Form edit jenis dokumen (Figma #253:625)
     */
    public function edit(Request $request, Response $response, string $id): void {
        $this->checkAccess();

        $typeId = (int) $id;
        $typeModel = new DocumentType();
        $type = $typeModel->getTypeWithRoute($typeId);

        if (!$type) {
            Flash::set('danger', 'Jenis dokumen tidak ditemukan.');
            $this->redirect('/staff/document-types');
            return;
        }

        $docName = $type['name'] ?? 'Surat Pengantar Magang';

        $this->render('staff.document-types.edit', [
            'title'       => $docName,
            'breadcrumbs' => [
                ['label' => 'Jenis Dokumen', 'url' => '/staff/document-types'],
                ['label' => $docName, 'url' => null],
            ],
            'type'        => $type,
        ], 'staff');
    }

    /**
     * Perbarui data jenis dokumen di MySQL.
     */
    public function update(Request $request, Response $response, string $id): void {
        $this->checkAccess();

        $typeId = (int) $id;
        $name = trim((string) $request->input('name', ''));
        $category = trim((string) $request->input('category', 'Magang'));
        $description = trim((string) $request->input('description', ''));
        $examiner = trim((string) $request->input('examiner', 'Admin Prodi'));
        $flowDest = trim((string) $request->input('flow_destination', 'tu'));

        if (empty($name)) {
            Flash::set('danger', 'Nama jenis dokumen wajib diisi.');
            $this->redirect('/staff/document-types/' . $typeId . '/edit');
            return;
        }

        $typeModel = new DocumentType();
        $typeModel->updateType($typeId, [
            'name'             => $name,
            'category'         => $category,
            'description'      => $description,
            'examiner'         => $examiner,
            'flow_destination' => $flowDest,
        ]);

        Flash::set('success', 'Perubahan jenis dokumen "' . $name . '" berhasil disimpan.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Toggle status aktif/nonaktif di MySQL.
     */
    public function toggleStatus(Request $request, Response $response, string $id): void {
        $this->checkAccess();
        $typeId = (int) $id;

        $typeModel = new DocumentType();
        $typeModel->toggleStatus($typeId);

        Flash::set('success', 'Status jenis dokumen berhasil diperbarui.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Hapus jenis dokumen dengan pencegahan hapus jika telah digunakan.
     */
    public function destroy(Request $request, Response $response, string $id): void {
        $this->checkAccess();
        $typeId = (int) $id;

        $typeModel = new DocumentType();
        if ($typeModel->hasTransactions($typeId)) {
            Flash::set('danger', 'Jenis dokumen tidak dapat dihapus karena telah digunakan pada dokumen transaksi.');
            $this->redirect('/staff/document-types');
            return;
        }

        $deleted = $typeModel->deleteType($typeId);
        if ($deleted) {
            Flash::set('success', 'Jenis dokumen berhasil dihapus.');
        } else {
            Flash::set('danger', 'Gagal menghapus jenis dokumen.');
        }

        $this->redirect('/staff/document-types');
    }
}
