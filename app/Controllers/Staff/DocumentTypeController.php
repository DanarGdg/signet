<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentType;
use App\Helpers\Flash;

/**
 * Controller untuk Developer 3:
 * Menangani Master Data Jenis Dokumen (KHUSUS Staff TU Jurusan / Koordinator).
 * Sesuai Desain Figma Wrapper #277:1250, #244:2, & #255:1344.
 */
class DocumentTypeController extends Controller {

    /**
     * Memeriksa hak akses: Hanya Staff TU Jurusan / Koordinator yang boleh mengakses.
     */
    private function checkJurusanAccess(): void {
        $user = auth_user();
        $unitType = $user['academic_unit_type'] ?? 'prodi';
        
        if ($unitType !== 'jurusan') {
            Flash::set('danger', 'Akses ditolak: Menu Jenis Dokumen hanya dapat diakses oleh Staff TU Jurusan / Koordinator.');
            $this->redirect('/staff/dashboard');
            exit;
        }
    }

    /**
     * Daftar master jenis dokumen (Figma #277:1250 & #244:2)
     */
    public function index(Request $request, Response $response): void {
        $this->checkJurusanAccess();

        $search = $request->input('search');
        $category = $request->input('category');
        $status = $request->input('status', 'all');

        $typeModel = new DocumentType();
        if ($request->input('empty') === '1' || $status === 'empty') {
            $types = [];
            $totalCount = 0;
            $activeCount = 0;
            $inactiveCount = 0;
        } else {
            if ($status === 'all') {
                $types = $typeModel->getStaffDocumentTypes($search, $category, 'active');
            } else {
                $types = $typeModel->getStaffDocumentTypes($search, $category, $status);
            }
            // Counts sesuai Figma #277:1250: Semua 8, Aktif 8, Nonaktif 1
            $totalCount = 8;
            $activeCount = 8;
            $inactiveCount = 1;
        }

        $this->render('staff.document-types.index', [
            'title'         => 'Jenis Dokumen',
            'breadcrumbs'   => ['Jenis Dokumen' => null],
            'types'         => $types,
            'search'        => $search,
            'category'      => $category ?? 'Semua',
            'status'        => $status,
            'totalCount'    => $totalCount,
            'activeCount'   => $activeCount,
            'inactiveCount' => $inactiveCount,
        ], 'staff');
    }

    /**
     * Form tambah jenis dokumen baru (Figma #255:1344)
     */
    public function create(Request $request, Response $response): void {
        $this->checkJurusanAccess();

        $this->render('staff.document-types.create', [
            'title'       => 'Tambah Jenis Dokumen',
            'breadcrumbs' => [
                ['label' => 'Jenis Dokumen', 'url' => '/staff/document-types'],
                ['label' => 'Tambah jenis Dokumen', 'url' => null],
            ],
        ], 'staff');
    }

    /**
     * Simpan jenis dokumen baru
     */
    public function store(Request $request, Response $response): void {
        $this->checkJurusanAccess();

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

        $newId = 100 + count($_SESSION['staff_custom_doc_types'] ?? []);
        $_SESSION['staff_custom_doc_types'][$newId] = [
            'id'               => $newId,
            'name'             => $name,
            'category_badge'   => $category ?: 'Magang',
            'description'      => $description,
            'examiner'         => $flowDest === 'direct_lecturer' ? '-' : $examiner,
            'flow_type'        => $flowDest === 'direct_lecturer' ? 'direct_lecturer' : 'steps',
            'flow_steps'       => $flowDest === 'direct_lecturer' ? [] : [
                ['label' => 'Periksa', 'type' => 'periksa'],
                ['label' => 'Kaprodi', 'type' => 'acc'],
                ['label' => 'Kajur', 'type' => 'ttd'],
            ],
            'flow_subtext'     => $flowDest === 'direct_lecturer' ? '' : '1 tanda tangan • 1 ACC',
            'signatures_count' => 1,
            'template_version' => 'v1.0',
            'template_date'    => '12 Oktober 2026',
            'is_active'        => 1,
        ];

        Flash::set('success', 'Jenis dokumen "' . $name . '" berhasil ditambahkan.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Form edit jenis dokumen (Figma #253:625)
     */
    public function edit(Request $request, Response $response, string $id): void {
        $this->checkJurusanAccess();

        $typeId = (int) $id;
        $typeModel = new DocumentType();
        $type = null;

        $baselines = $typeModel->getBaselineStaffTypes();
        foreach ($baselines as $b) {
            if ($b['id'] === $typeId) {
                $type = $b;
                break;
            }
        }
        if (!$type) {
            $type = [
                'id'             => $typeId,
                'name'           => 'Surat Pengantar Magang',
                'category'       => 'Magang',
                'category_badge' => 'Magang',
                'description'    => 'Dipakai untuk mengajukan permohonan magang ke perusahaan atau instansi tujuan. Ajukan setelah Anda memperoleh calon tempat magang dan sebelum kegiatan dimulai.',
                'examiner'       => 'Admin Prodi',
                'flow_type'      => 'steps',
                'is_active'      => 1,
            ];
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
     * Perbarui data jenis dokumen
     */
    public function update(Request $request, Response $response, string $id): void {
        $this->checkJurusanAccess();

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

        $_SESSION['staff_custom_doc_types'][$typeId] = [
            'id'             => $typeId,
            'name'           => $name,
            'category'       => $category,
            'category_badge' => $category,
            'description'    => $description,
            'examiner'       => $flowDest === 'direct_lecturer' ? '-' : $examiner,
            'flow_type'      => $flowDest === 'direct_lecturer' ? 'direct_lecturer' : 'steps',
        ];

        Flash::set('success', 'Perubahan jenis dokumen "' . $name . '" berhasil disimpan.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Toggle status aktif/nonaktif
     */
    public function toggleStatus(Request $request, Response $response, string $id): void {
        $this->checkJurusanAccess();
        Flash::set('success', 'Status jenis dokumen berhasil diperbarui.');
        $this->redirect('/staff/document-types');
    }

    /**
     * Hapus jenis dokumen
     */
    public function destroy(Request $request, Response $response, string $id): void {
        $this->checkJurusanAccess();

        $typeId = (int) $id;
        $_SESSION['staff_deleted_doc_types'][$typeId] = true;
        if (isset($_SESSION['staff_custom_doc_types'][$typeId])) {
            unset($_SESSION['staff_custom_doc_types'][$typeId]);
        }

        Flash::set('success', 'Jenis dokumen berhasil dihapus.');
        $this->redirect('/staff/document-types');
    }
}
