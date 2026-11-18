<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Helpers\Session;
use App\Helpers\Flash;

class TemplateController extends Controller {
    /**
     * Standard 6 templates as specified in Figma design
     */
    private function getStandardTemplates(): array {
        return [
            1 => [
                'id'            => 1,
                'name'          => 'Surat Pengantar Magang',
                'description'   => 'Pengantar resmi untuk permohonan magang ke perusahaan.',
                'category'      => 'Magang',
                'type_category' => 'Magang',
                'version'       => '2.1',
                'updated_at'    => '2026-10-12 09:00:00',
                'is_recent'     => true,
                'review_scope'  => 'prodi',
                'inspector'     => 'Admin Prodi',
                'approval_flow' => ['Kaprodi', 'Kajur'],
                'file_path'     => 'storage/templates/template_pengantar_magang.pdf',
                'unit_name'     => 'Teknik Informatika',
            ],
            2 => [
                'id'            => 2,
                'name'          => 'Surat Rekomendasi Magang',
                'description'   => 'Rekomendasi dari prodi untuk kebutuhan seleksi magang.',
                'category'      => 'Magang',
                'type_category' => 'Magang',
                'version'       => '1.4',
                'updated_at'    => '2026-09-28 10:00:00',
                'is_recent'     => false,
                'review_scope'  => 'prodi',
                'inspector'     => 'Admin Prodi',
                'approval_flow' => ['Kaprodi'],
                'file_path'     => 'storage/templates/template_rekomendasi_magang.pdf',
                'unit_name'     => 'Teknik Informatika',
            ],
            3 => [
                'id'            => 3,
                'name'          => 'Surat Keterangan Mahasiswa Aktif',
                'description'   => 'Bukti status mahasiswa aktif untuk beasiswa atau instansi.',
                'category'      => 'Keterangan',
                'type_category' => 'Keterangan',
                'version'       => '3.0',
                'updated_at'    => '2026-09-02 11:00:00',
                'is_recent'     => false,
                'review_scope'  => 'prodi',
                'inspector'     => 'Bagian Akademik',
                'approval_flow' => ['Kajur'],
                'file_path'     => 'storage/templates/template_surat_aktif.pdf',
                'unit_name'     => 'Teknik Informatika',
            ],
            4 => [
                'id'            => 4,
                'name'          => 'Surat Keterangan Lulus (SKL)',
                'description'   => 'Keterangan kelulusan sebelum ijazah diterbitkan.',
                'category'      => 'Akademik',
                'type_category' => 'Akademik',
                'version'       => '1.2',
                'updated_at'    => '2026-08-15 14:00:00',
                'is_recent'     => false,
                'review_scope'  => 'prodi',
                'inspector'     => 'Kasubag Akademik',
                'approval_flow' => ['Kaprodi', 'Kajur'],
                'file_path'     => 'storage/templates/template_skl.pdf',
                'unit_name'     => 'Teknik Informatika',
            ],
            5 => [
                'id'            => 5,
                'name'          => 'Surat Persetujuan MBKM',
                'description'   => 'Persetujuan jurusan untuk mengikuti kegiatan MBKM di luar kampus.',
                'category'      => 'Kegiatan',
                'type_category' => 'Kegiatan',
                'version'       => '2.0',
                'updated_at'    => '2026-08-30 08:30:00',
                'is_recent'     => false,
                'review_scope'  => 'prodi',
                'inspector'     => 'Koordinator MBKM',
                'approval_flow' => ['Kaprodi', 'Kajur'],
                'file_path'     => 'storage/templates/template_persetujuan_mbkm.pdf',
                'unit_name'     => 'Teknik Informatika',
            ],
            6 => [
                'id'            => 6,
                'name'          => 'Surat Rekomendasi Lomba',
                'description'   => 'Rekomendasi untuk mengikuti perlombaan tingkat nasional.',
                'category'      => 'Kegiatan',
                'type_category' => 'Kegiatan',
                'version'       => '1.1',
                'updated_at'    => '2026-10-09 16:00:00',
                'is_recent'     => false,
                'review_scope'  => 'prodi',
                'inspector'     => 'Admin Keuangan',
                'approval_flow' => ['Kaprodi', 'Kajur'],
                'file_path'     => 'storage/templates/template_rekomendasi_lomba.pdf',
                'unit_name'     => 'Teknik Informatika',
            ],
        ];
    }

    public function index(Request $request, Response $response): void {
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);

        $search = trim((string) $request->input('search', ''));
        $category = trim((string) $request->input('category', 'semua'));

        $templateModel = new DocumentTemplate();
        $dbTemplates = [];
        try {
            $dbTemplates = $templateModel->getTemplatesForUser($academicUnitId, null, null);
        } catch (\Throwable $e) {
            $dbTemplates = [];
        }

        // Build list starting from standard Figma templates
        $standards = $this->getStandardTemplates();
        $merged = [];
        $matchedDbIds = [];

        foreach ($standards as $stdKey => $std) {
            $foundDb = null;
            foreach ($dbTemplates as $dbt) {
                if (strcasecmp(trim($dbt['name']), trim($std['name'])) === 0) {
                    $foundDb = $dbt;
                    break;
                }
            }

            if ($foundDb) {
                $matchedDbIds[] = $foundDb['id'];
                $item = array_merge($std, $foundDb);
                // Keep Figma specified metadata if DB has default/generic values
                if (!empty($std['inspector'])) {
                    $item['inspector'] = $std['inspector'];
                }
                if (!empty($std['approval_flow'])) {
                    $item['approval_flow'] = $std['approval_flow'];
                }
                if (!empty($std['category'])) {
                    $item['type_category'] = $std['category'];
                }
                if (isset($std['is_recent'])) {
                    $item['is_recent'] = $std['is_recent'];
                }
                $merged[] = $item;
            } else {
                $merged[] = $std;
            }
        }

        // Add any additional templates from DB that aren't in standard 6
        foreach ($dbTemplates as $dbt) {
            if (!in_array($dbt['id'], $matchedDbIds, true)) {
                $merged[] = $dbt;
            }
        }

        // Apply filters
        $filtered = [];
        $searchLower = strtolower($search);
        $catLower = strtolower($category);

        foreach ($merged as $item) {
            $itemCategory = strtolower($item['type_category'] ?? $item['category'] ?? '');
            if ($catLower !== 'semua' && $catLower !== '') {
                if ($itemCategory !== $catLower && !str_contains($itemCategory, $catLower)) {
                    continue;
                }
            }

            if ($searchLower !== '') {
                $nameLower = strtolower($item['name'] ?? '');
                $descLower = strtolower($item['description'] ?? '');
                if (!str_contains($nameLower, $searchLower) && !str_contains($descLower, $searchLower) && !str_contains($itemCategory, $searchLower)) {
                    continue;
                }
            }

            $filtered[] = $item;
        }

        $documentTypes = [];
        try {
            $documentTypes = (new DocumentType())->getActiveTypesForStudent($academicUnitId);
        } catch (\Throwable $e) {
            $documentTypes = [];
        }

        $this->render('mahasiswa.templates.index', [
            'title'           => 'Template Dokumen',
            'templates'       => $filtered,
            'totalTemplates'  => count($merged),
            'documentTypes'   => $documentTypes,
            'currentSearch'   => $search,
            'currentCategory' => $category,
        ], 'app');
    }

    public function detail(Request $request, Response $response, string $id): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);
        $template = null;
        try {
            $template = $templateModel->getDetailsById((int) $id, $academicUnitId);
        } catch (\Throwable $e) {
            $template = null;
        }

        if (!$template) {
            $standards = $this->getStandardTemplates();
            if (isset($standards[(int) $id])) {
                $template = $standards[(int) $id];
            } else {
                Flash::set('danger', 'Template dokumen tidak ditemukan.');
                $this->redirect('/templates');
                return;
            }
        }

        $this->render('mahasiswa.templates.detail', [
            'title'    => $template['name'],
            'template' => $template,
        ], 'app');
    }

    public function download(Request $request, Response $response, string $id): void {
        $templateModel = new DocumentTemplate();
        $user = Session::get('user');
        $academicUnitId = (int) ($user['academic_unit_id'] ?? 2);
        $template = null;
        try {
            $template = $templateModel->getDetailsById((int) $id, $academicUnitId);
        } catch (\Throwable $e) {
            $template = null;
        }

        if (!$template) {
            $standards = $this->getStandardTemplates();
            if (isset($standards[(int) $id])) {
                $template = $standards[(int) $id];
            } else {
                Flash::set('danger', 'Template tidak ditemukan.');
                $this->redirect('/templates');
                return;
            }
        }

        $targetFilePath = null;
        if (!empty($template['file_path'])) {
            $relPath = ltrim($template['file_path'], '/\\');
            $candidate1 = BASE_PATH . '/' . $relPath;
            $candidate2 = BASE_PATH . '/public/' . $relPath;

            if (file_exists($candidate1) && is_readable($candidate1)) {
                $targetFilePath = $candidate1;
            } elseif (file_exists($candidate2) && is_readable($candidate2)) {
                $targetFilePath = $candidate2;
            }
        }

        if (!$targetFilePath || !file_exists($targetFilePath)) {
            $fallback = BASE_PATH . '/public/assets/docs/sample_template.pdf';
            if (file_exists($fallback)) {
                $targetFilePath = $fallback;
            }
        }

        // Fallback teks jika berkas fisik PDF belum tersedia
        if (!$targetFilePath || !file_exists($targetFilePath)) {
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $template['name']) . '_v' . ($template['version'] ?? '1') . '.txt';
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
            echo "========================================================\n";
            echo "POLITEKNIK NEGERI BATAM - TEMPLATE RESMI ELEKTRONIK\n";
            echo "========================================================\n\n";
            echo "Nama Dokumen  : " . $template['name'] . "\n";
            echo "Versi         : v" . ($template['version'] ?? '1.0') . "\n";
            echo "Unit Akademik : " . ($template['unit_name'] ?? 'Teknik Informatika') . "\n";
            echo "Kategori      : " . ($template['type_category'] ?? 'Akademik') . "\n\n";
            echo "INSTRUKSI PENGGUNAAN:\n";
            echo "1. Isi bagian bertanda [ ] dengan identitas Anda.\n";
            echo "2. JANGAN mengubah format penanda {{nomor_surat}}, {{ttd_kaprodi}}, dan {{qr_verifikasi}}.\n";
            echo "3. Simpan dokumen sebagai format PDF sebelum diajukan ke SIGNET.\n";
            exit;
        }

        $fileName = basename($targetFilePath);
        if (!str_ends_with(strtolower($fileName), '.pdf') && !str_ends_with(strtolower($fileName), '.docx')) {
            $fileName .= '.pdf';
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Content-Length: ' . filesize($targetFilePath));
        if (ob_get_level()) {
            ob_end_clean();
        }
        readfile($targetFilePath);
        exit;
    }
}
