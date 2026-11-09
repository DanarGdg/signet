<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentType;

/**
 * Controller Placeholder untuk Developer 3:
 * Menangani Master Data Jenis Dokumen (Khusus Staff TU Jurusan / Koordinator).
 * Sesuai Desain Figma Wrapper #277:1250.
 */
class DocumentTypeController extends Controller {

    /**
     * Daftar master jenis dokumen
     */
    public function index(Request $request, Response $response): void {
        $typeModel = new DocumentType();
        $types = $typeModel->all();

        $this->render('staff.document-types.index', [
            'title' => 'Master Jenis Dokumen',
            'types' => $types,
        ], 'staff');
    }

    /**
     * Form tambah jenis dokumen baru
     */
    public function create(Request $request, Response $response): void {
        $this->render('staff.document-types.create', [
            'title' => 'Tambah Jenis Dokumen',
        ], 'staff');
    }

    /**
     * Simpan jenis dokumen baru
     */
    public function store(Request $request, Response $response): void {
        // TODO: Dev 3 simpan data ke tabel document_types dan approval_routes
        $this->redirect('/staff/document-types');
    }

    /**
     * Form edit jenis dokumen
     */
    public function edit(Request $request, Response $response, string $id): void {
        $typeModel = new DocumentType();
        $type = $typeModel->find((int) $id);

        $this->render('staff.document-types.edit', [
            'title' => 'Edit Jenis Dokumen',
            'type'  => $type,
        ], 'staff');
    }

    /**
     * Perbarui data jenis dokumen
     */
    public function update(Request $request, Response $response, string $id): void {
        // TODO: Dev 3 update data ke tabel document_types
        $this->redirect('/staff/document-types');
    }
}
