<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;

/**
 * Uji Konfigurasi Master Jenis Dokumen, Template Dokumen, dan Rute Persetujuan di Seeder
 * Issue 03 - Seeder Jenis Dokumen, Template, dan Rute Approval
 */
class DocumentTemplatesAndApprovalRoutesSeederTest {
    private PDO $db;
    private string $seedsSqlContent;
    private string $basePath;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $this->basePath = BASE_PATH;

        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk DocumentTemplatesAndApprovalRoutesSeederTest.");
        }
        $this->db = $db;

        $seedsPath = $this->basePath . '/database/seeds.sql';
        if (!file_exists($seedsPath)) {
            throw new RuntimeException("File database/seeds.sql tidak ditemukan.");
        }
        $content = file_get_contents($seedsPath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca file database/seeds.sql");
        }
        $this->seedsSqlContent = $content;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDocumentTypesHaveJtikUnitAndAccurateOperationalDescriptions',
            'testDocumentTemplatesTableHasTenActiveTemplatesWithPreciseUnits',
            'testDocumentTemplateVersionsHasActiveV1AndValidSystemPlaceholders',
            'testSeededTemplatesMatchPhysicalPdfMarkersViaRealPdfEngine',
            'testApprovalRoutesTableHasExpectedDefaultRoutes',
            'testAllSeededSignStepsHaveExplicitSignatureMarkerAndNoLegacyDosenLabel',
            'testSeedsSqlHasCleanSeederDefinitions',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    /**
     * Kriteria 1: Seluruh 6 jenis dokumen di tabel document_types memiliki academic_unit_id = 1 (JTIK)
     * dan deskripsi operasional yang akurat.
     */
    public function testDocumentTypesHaveJtikUnitAndAccurateOperationalDescriptions(): void {
        $expectedTypes = [
            1 => [
                'code' => 'SK-AKTIF',
                'category' => 'pejabat',
                'review_scope' => 'jurusan',
                'academic_unit_id' => 1,
                'requires_letter_number' => 1,
            ],
            2 => [
                'code' => 'SP-MAGANG-TI',
                'category' => 'pejabat',
                'review_scope' => 'prodi',
                'academic_unit_id' => 2,
                'requires_letter_number' => 1,
            ],
            3 => [
                'code' => 'ACC-MBKM',
                'category' => 'pejabat',
                'review_scope' => 'prodi',
                'academic_unit_id' => 1,
                'requires_letter_number' => 1,
            ],
            4 => [
                'code' => 'ACC-TA',
                'category' => 'langsung_dosen',
                'review_scope' => 'dosen',
                'academic_unit_id' => 1,
                'requires_letter_number' => 0,
            ],
            5 => [
                'code' => 'SBM-01',
                'category' => 'tanda_tangan_mandiri',
                'review_scope' => 'none',
                'academic_unit_id' => 1,
                'requires_letter_number' => 0,
            ],
            6 => [
                'code' => 'REC-LOMBA',
                'category' => 'pejabat',
                'review_scope' => 'jurusan',
                'academic_unit_id' => 1,
                'requires_letter_number' => 1,
            ],
        ];

        foreach ($expectedTypes as $id => $exp) {
            $stmt = $this->db->prepare("SELECT id, name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active FROM document_types WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException("Jenis dokumen ID {$id} ({$exp['code']}) tidak ditemukan di tabel document_types.");
            }

            if ($row['code'] !== $exp['code']) {
                throw new RuntimeException("Kode jenis dokumen ID {$id} salah. Diharapkan: {$exp['code']}, Ditemukan: {$row['code']}.");
            }

            if ((int)$row['academic_unit_id'] !== $exp['academic_unit_id']) {
                throw new RuntimeException("academic_unit_id jenis dokumen {$exp['code']} salah. Diharapkan: {$exp['academic_unit_id']}, Ditemukan: " . var_export($row['academic_unit_id'], true));
            }

            if ($row['category'] !== $exp['category']) {
                throw new RuntimeException("category jenis dokumen {$exp['code']} salah. Diharapkan: {$exp['category']}, Ditemukan: {$row['category']}.");
            }

            if ($row['review_scope'] !== $exp['review_scope']) {
                throw new RuntimeException("review_scope jenis dokumen {$exp['code']} salah. Diharapkan: {$exp['review_scope']}, Ditemukan: {$row['review_scope']}.");
            }

            if ((int)$row['requires_letter_number'] !== $exp['requires_letter_number']) {
                throw new RuntimeException("requires_letter_number jenis dokumen {$exp['code']} salah. Diharapkan: {$exp['requires_letter_number']}, Ditemukan: {$row['requires_letter_number']}.");
            }

            if (empty($row['description']) || strlen(trim($row['description'])) < 10) {
                throw new RuntimeException("Deskripsi jenis dokumen {$exp['code']} belum diisi dengan deskripsi operasional yang akurat.");
            }

            if ((int)$row['is_active'] !== 1) {
                throw new RuntimeException("Jenis dokumen {$exp['code']} harus aktif (is_active = 1).");
            }
        }
    }

    /**
     * Kriteria 2: Tabel document_templates memuat 10 master template aktif yang terikat ke berkas fisik
     * PDF terkait di storage dengan pemisahan unit presisi (5 template spesifik prodi dan 5 template bersama JTIK).
     */
    public function testDocumentTemplatesTableHasTenActiveTemplatesWithPreciseUnits(): void {
        $stmt = $this->db->query("
            SELECT id, document_type_id, academic_unit_id, name, description, file_path, preview_pdf_path, version, uploaded_by, is_active
            FROM document_templates
            WHERE is_active = 1
            ORDER BY id ASC
        ");
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($templates) < 10) {
            throw new RuntimeException("Tabel document_templates harus memuat minimal 10 template aktif, ditemukan: " . count($templates));
        }

        $expectedTemplates = [
            1 => [
                'document_type_id' => 2,
                'academic_unit_id' => 2, // Prodi TI
                'docx_file_name'   => 'template_pengantar_magang_prodi_TI.docx',
                'pdf_file_name'    => 'template_pengantar_magang_prodi_TI.pdf',
            ],
            2 => [
                'document_type_id' => 7,
                'academic_unit_id' => 3, // Prodi TMD
                'docx_file_name'   => 'template_pengantar_magang_prodi_TMD.docx',
                'pdf_file_name'    => 'template_pengantar_magang_prodi_TMD.pdf',
            ],
            3 => [
                'document_type_id' => 8,
                'academic_unit_id' => 4, // Prodi TMJ
                'docx_file_name'   => 'template_pengantar_magang_prodi_TMJ.docx',
                'pdf_file_name'    => 'template_pengantar_magang_prodi_TMJ.pdf',
            ],
            4 => [
                'document_type_id' => 9,
                'academic_unit_id' => 5, // Prodi RKS
                'docx_file_name'   => 'template_pengantar_magang_prodi_RKS.docx',
                'pdf_file_name'    => 'template_pengantar_magang_prodi_RKS.pdf',
            ],
            5 => [
                'document_type_id' => 10,
                'academic_unit_id' => 6, // Prodi TKJ
                'docx_file_name'   => 'template_pengantar_magang_prodi_TKJ.docx',
                'pdf_file_name'    => 'template_pengantar_magang_prodi_TKJ.pdf',
            ],
            6 => [
                'document_type_id' => 1,
                'academic_unit_id' => 1, // JTIK Bersama
                'docx_file_name'   => 'template_surat_aktif_jtik.docx',
                'pdf_file_name'    => 'template_surat_aktif_jtik.pdf',
            ],
            7 => [
                'document_type_id' => 6,
                'academic_unit_id' => 1, // JTIK Bersama
                'docx_file_name'   => 'template_rekomendasi_lomba_jtik.docx',
                'pdf_file_name'    => 'template_rekomendasi_lomba_jtik.pdf',
            ],
            8 => [
                'document_type_id' => 3,
                'academic_unit_id' => 1, // JTIK Bersama
                'docx_file_name'   => 'template_persetujuan_mbkm_jtik.docx',
                'pdf_file_name'    => 'template_persetujuan_mbkm_jtik.pdf',
            ],
            9 => [
                'document_type_id' => 4,
                'academic_unit_id' => 1, // JTIK Bersama
                'docx_file_name'   => 'template_persetujuan_ta_jtik.docx',
                'pdf_file_name'    => 'template_persetujuan_ta_jtik.pdf',
            ],
            10 => [
                'document_type_id' => 5,
                'academic_unit_id' => 1, // JTIK Bersama
                'docx_file_name'   => 'template_bebas_pustaka_mandiri.docx',
                'pdf_file_name'    => 'template_bebas_pustaka_mandiri.pdf',
            ],
        ];

        $templatesById = [];
        foreach ($templates as $t) {
            $templatesById[(int)$t['id']] = $t;
        }

        foreach ($expectedTemplates as $id => $exp) {
            if (!isset($templatesById[$id])) {
                throw new RuntimeException("Template ID {$id} tidak ditemukan di tabel document_templates.");
            }

            $tmpl = $templatesById[$id];

            if ((int)$tmpl['document_type_id'] !== $exp['document_type_id']) {
                throw new RuntimeException("Template ID {$id} memiliki document_type_id {$tmpl['document_type_id']}, diharapkan {$exp['document_type_id']}.");
            }

            if ((int)$tmpl['academic_unit_id'] !== $exp['academic_unit_id']) {
                throw new RuntimeException("Template ID {$id} memiliki academic_unit_id {$tmpl['academic_unit_id']}, diharapkan {$exp['academic_unit_id']}.");
            }

            $expectedDocxPath = 'storage/templates/' . $exp['docx_file_name'];
            if ($tmpl['file_path'] !== $expectedDocxPath) {
                throw new RuntimeException("Template ID {$id} memiliki file_path '{$tmpl['file_path']}', diharapkan '{$expectedDocxPath}'.");
            }

            $expectedPdfPath = 'storage/templates/' . $exp['pdf_file_name'];
            if (($tmpl['preview_pdf_path'] ?? '') !== $expectedPdfPath) {
                throw new RuntimeException("Template ID {$id} memiliki preview_pdf_path '" . ($tmpl['preview_pdf_path'] ?? '') . "', diharapkan '{$expectedPdfPath}'.");
            }

            $physicalDocxPath = $this->basePath . '/' . $tmpl['file_path'];
            if (!file_exists($physicalDocxPath)) {
                throw new RuntimeException("Berkas fisik DOCX template untuk ID {$id} tidak ditemukan di {$physicalDocxPath}");
            }

            $physicalPdfPath = $this->basePath . '/' . $tmpl['preview_pdf_path'];
            if (!file_exists($physicalPdfPath)) {
                throw new RuntimeException("Berkas fisik PDF pratinjau template untuk ID {$id} tidak ditemukan di {$physicalPdfPath}");
            }
        }
    }

    /**
     * Kriteria 3: Tabel document_template_versions memuat data riwayat versi (v1.0),
     * ukuran berkas KB, dan daftar placeholder sistem yang sesuai.
     */
    public function testDocumentTemplateVersionsHasActiveV1AndValidSystemPlaceholders(): void {
        $expectedPlaceholdersByTemplateId = [
            1 => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
            2 => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
            3 => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
            4 => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
            5 => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
            6 => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
            7 => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
            8 => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
            9 => ['{{ttd}}', '{{qr_verifikasi}}'],
            10 => ['{{ttd}}', '{{qr_verifikasi}}'],
        ];

        for ($templateId = 1; $templateId <= 10; $templateId++) {
            $stmt = $this->db->prepare("
                SELECT id, template_id, version_string, version_number, file_path, file_name, file_size_kb, system_placeholders, is_active
                FROM document_template_versions
                WHERE template_id = ? AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([$templateId]);
            $ver = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ver) {
                throw new RuntimeException("Template ID {$templateId} tidak memiliki versi aktif di document_template_versions.");
            }

            if ($ver['version_string'] !== 'v1.0') {
                throw new RuntimeException("Versi template ID {$templateId} harus 'v1.0', didapat: '{$ver['version_string']}'.");
            }

            if ((int)$ver['file_size_kb'] <= 0) {
                throw new RuntimeException("file_size_kb untuk template ID {$templateId} harus bernilai positif.");
            }

            $rawPlaceholders = $ver['system_placeholders'];
            if (empty($rawPlaceholders)) {
                throw new RuntimeException("system_placeholders untuk template ID {$templateId} tidak boleh kosong.");
            }

            $decoded = json_decode($rawPlaceholders, true);
            if (!is_array($decoded)) {
                throw new RuntimeException("system_placeholders untuk template ID {$templateId} harus berupa format JSON valid.");
            }

            $expected = $expectedPlaceholdersByTemplateId[$templateId];
            sort($expected);
            sort($decoded);

            if ($decoded !== $expected) {
                throw new RuntimeException(
                    "system_placeholders untuk template ID {$templateId} tidak cocok. Diharapkan: " .
                    json_encode($expected) . ", Didapat: " . json_encode($decoded)
                );
            }
        }
    }

    /**
     * Kriteria 4: Tabel approval_routes menetapkan rute default:
     * - SP-MAGANG: Staff TU -> Kaprodi sign -> Kajur sign
     * - SK-AKTIF: Staff TU -> Kajur sign
     * - REC-LOMBA: Staff TU -> Kajur sign
     * - ACC-MBKM: Staff TU -> Kaprodi sign
     * - ACC-TA: Dosen sign
     */
    public function testApprovalRoutesTableHasExpectedDefaultRoutes(): void {
        // 1. SP-MAGANG-TI (type 2)
        $stmt = $this->db->prepare("SELECT step_order, role_type, role_label, action_type, signature_marker, assigned_user_id FROM approval_routes WHERE document_type_id = 2 ORDER BY step_order ASC");
        $stmt->execute();
        $magangSteps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($magangSteps) !== 3) {
            throw new RuntimeException("Rute SP-MAGANG harus memiliki 3 langkah, ditemukan: " . count($magangSteps));
        }
        if ($magangSteps[0]['role_type'] !== 'staff_tu' || $magangSteps[0]['action_type'] !== 'verify' || $magangSteps[0]['signature_marker'] !== null) {
            throw new RuntimeException("Langkah 1 SP-MAGANG harus staff_tu verify dengan signature_marker NULL");
        }
        if ($magangSteps[1]['role_type'] !== 'penandatangan' || $magangSteps[1]['action_type'] !== 'sign' || (int)$magangSteps[1]['assigned_user_id'] !== 3 || $magangSteps[1]['signature_marker'] !== '{{ttd_1}}') {
            throw new RuntimeException("Langkah 2 SP-MAGANG harus Kaprodi (user 3) sign dengan {{ttd_1}}, didapat role: {$magangSteps[1]['role_type']}, marker: " . var_export($magangSteps[1]['signature_marker'], true));
        }
        if ($magangSteps[2]['role_type'] !== 'penandatangan' || $magangSteps[2]['action_type'] !== 'sign' || (int)$magangSteps[2]['assigned_user_id'] !== 4 || $magangSteps[2]['signature_marker'] !== '{{ttd_2}}') {
            throw new RuntimeException("Langkah 3 SP-MAGANG harus Kajur (user 4) sign dengan {{ttd_2}}");
        }

        // 2. SK-AKTIF (type 1)
        $stmt = $this->db->prepare("SELECT step_order, role_type, role_label, action_type, signature_marker, assigned_user_id FROM approval_routes WHERE document_type_id = 1 ORDER BY step_order ASC");
        $stmt->execute();
        $skSteps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($skSteps) !== 2) {
            throw new RuntimeException("Rute SK-AKTIF harus memiliki 2 langkah, ditemukan: " . count($skSteps));
        }
        if ($skSteps[0]['role_type'] !== 'staff_tu' || $skSteps[0]['action_type'] !== 'verify' || $skSteps[0]['signature_marker'] !== null) {
            throw new RuntimeException("Langkah 1 SK-AKTIF harus staff_tu verify");
        }
        if ($skSteps[1]['role_type'] !== 'penandatangan' || $skSteps[1]['action_type'] !== 'sign' || (int)$skSteps[1]['assigned_user_id'] !== 4 || $skSteps[1]['signature_marker'] !== '{{ttd_1}}') {
            throw new RuntimeException("Langkah 2 SK-AKTIF harus Kajur (user 4) sign dengan {{ttd_1}}");
        }

        // 3. REC-LOMBA (type 6)
        $stmt = $this->db->prepare("SELECT step_order, role_type, role_label, action_type, signature_marker, assigned_user_id FROM approval_routes WHERE document_type_id = 6 ORDER BY step_order ASC");
        $stmt->execute();
        $lombaSteps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($lombaSteps) !== 2) {
            throw new RuntimeException("Rute REC-LOMBA harus memiliki 2 langkah, ditemukan: " . count($lombaSteps));
        }
        if ($lombaSteps[0]['role_type'] !== 'staff_tu' || $lombaSteps[0]['action_type'] !== 'verify' || $lombaSteps[0]['signature_marker'] !== null) {
            throw new RuntimeException("Langkah 1 REC-LOMBA harus staff_tu verify");
        }
        if ($lombaSteps[1]['role_type'] !== 'penandatangan' || $lombaSteps[1]['action_type'] !== 'sign' || (int)$lombaSteps[1]['assigned_user_id'] !== 4 || $lombaSteps[1]['signature_marker'] !== '{{ttd_1}}') {
            throw new RuntimeException("Langkah 2 REC-LOMBA harus Kajur (user 4) sign dengan {{ttd_1}}");
        }

        // 4. ACC-MBKM (type 3)
        $stmt = $this->db->prepare("SELECT step_order, role_type, role_label, action_type, signature_marker, assigned_user_id FROM approval_routes WHERE document_type_id = 3 ORDER BY step_order ASC");
        $stmt->execute();
        $mbkmSteps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($mbkmSteps) !== 2) {
            throw new RuntimeException("Rute ACC-MBKM harus memiliki 2 langkah, ditemukan: " . count($mbkmSteps));
        }
        if ($mbkmSteps[0]['role_type'] !== 'staff_tu' || $mbkmSteps[0]['action_type'] !== 'verify' || $mbkmSteps[0]['signature_marker'] !== null) {
            throw new RuntimeException("Langkah 1 ACC-MBKM harus staff_tu verify");
        }
        if ($mbkmSteps[1]['role_type'] !== 'penandatangan' || $mbkmSteps[1]['action_type'] !== 'sign' || (int)$mbkmSteps[1]['assigned_user_id'] !== 3 || $mbkmSteps[1]['signature_marker'] !== '{{ttd_1}}') {
            throw new RuntimeException("Langkah 2 ACC-MBKM harus Kaprodi (user 3) sign dengan {{ttd_1}}");
        }

        // 5. ACC-TA (type 4)
        $stmt = $this->db->prepare("SELECT step_order, role_type, role_label, action_type, signature_marker, assigned_user_id FROM approval_routes WHERE document_type_id = 4 ORDER BY step_order ASC");
        $stmt->execute();
        $taSteps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($taSteps) !== 1) {
            throw new RuntimeException("Rute ACC-TA harus memiliki 1 langkah, ditemukan: " . count($taSteps));
        }
        if ($taSteps[0]['role_type'] !== 'penandatangan' || $taSteps[0]['action_type'] !== 'sign' || $taSteps[0]['signature_marker'] !== '{{ttd}}') {
            throw new RuntimeException("Langkah 1 ACC-TA harus penandatangan sign dengan {{ttd}}");
        }
        if ($taSteps[0]['role_label'] !== 'Dosen') {
            throw new RuntimeException("Label langkah 1 ACC-TA harus 'Dosen', didapat: '{$taSteps[0]['role_label']}'");
        }
    }

    /**
     * Memastikan setiap versi template aktif di database memiliki berkas PDF fisik
     * yang seluruh penandanya cocok 100% dengan metadata system_placeholders di DB.
     */
    public function testSeededTemplatesMatchPhysicalPdfMarkersViaRealPdfEngine(): void {
        $stmt = $this->db->query("
            SELECT tv.template_id, tv.file_path, tv.preview_pdf_path, tv.system_placeholders, dt.system_placeholders AS dt_placeholders
            FROM document_template_versions tv
            JOIN document_templates t ON t.id = tv.template_id
            JOIN document_types dt ON dt.id = t.document_type_id
            WHERE tv.is_active = 1 AND t.id BETWEEN 1 AND 10
            ORDER BY tv.template_id ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== 10) {
            throw new RuntimeException("Harus ada 10 template aktif, ditemukan: " . count($rows));
        }

        foreach ($rows as $row) {
            $expected = json_decode((string) $row['system_placeholders'], true);
            $dtExpected = json_decode((string) $row['dt_placeholders'], true);
            if (!is_array($expected) || !is_array($dtExpected)) {
                throw new RuntimeException("Metadata system_placeholders template ID {$row['template_id']} tidak valid.");
            }
            sort($expected);
            sort($dtExpected);
            if ($expected !== $dtExpected) {
                throw new RuntimeException(
                    "system_placeholders document_types dan document_template_versions template ID {$row['template_id']} tidak sinkron."
                );
            }

            $absPdfPath = $this->basePath . '/' . ltrim((string) ($row['preview_pdf_path'] ?? ''), '/');
            $scan = \App\Helpers\PdfSigner::scanMarkers($absPdfPath, $expected);
            if (($scan['status'] ?? '') !== 'success' || empty($scan['has_markers'])) {
                throw new RuntimeException(
                    "PDF pratinjau fisik template ID {$row['template_id']} tidak memuat seluruh metadata system_placeholders: " .
                    json_encode($scan['missing'] ?? $scan)
                );
            }

            $absDocxPath = $this->basePath . '/' . ltrim((string) $row['file_path'], '/');
            $docxMarkers = \App\Helpers\FileUpload::extractDocxMarkers($absDocxPath);
            $missingDocx = array_values(array_diff($expected, $docxMarkers));
            if ($missingDocx !== []) {
                throw new RuntimeException(
                    "DOCX fisik template ID {$row['template_id']} tidak memuat seluruh metadata system_placeholders: " .
                    json_encode($missingDocx)
                );
            }
        }
    }

    /**
     * Memastikan seluruh baris sign pada approval_routes dan document_approval_steps memiliki
     * signature_marker terisi, dan tidak ada lagi role_label 'Dosen Pembimbing'.
     */
    public function testAllSeededSignStepsHaveExplicitSignatureMarkerAndNoLegacyDosenLabel(): void {
        $nullRouteCount = (int) $this->db->query("
            SELECT COUNT(*) FROM approval_routes
            WHERE action_type = 'sign' AND (signature_marker IS NULL OR signature_marker = '')
        ")->fetchColumn();
        if ($nullRouteCount !== 0) {
            throw new RuntimeException("Ditemukan {$nullRouteCount} baris approval_routes bertipe sign tanpa signature_marker.");
        }

        $nullStepCount = (int) $this->db->query("
            SELECT COUNT(*) FROM document_approval_steps
            WHERE action_type = 'sign' AND (signature_marker IS NULL OR signature_marker = '')
        ")->fetchColumn();
        if ($nullStepCount !== 0) {
            throw new RuntimeException("Ditemukan {$nullStepCount} baris document_approval_steps bertipe sign tanpa signature_marker.");
        }

        $legacyRouteLabel = (int) $this->db->query("
            SELECT COUNT(*) FROM approval_routes WHERE role_label = 'Dosen Pembimbing'
        ")->fetchColumn();
        $legacyStepLabel = (int) $this->db->query("
            SELECT COUNT(*) FROM document_approval_steps WHERE role_label = 'Dosen Pembimbing'
        ")->fetchColumn();
        if ($legacyRouteLabel !== 0 || $legacyStepLabel !== 0) {
            throw new RuntimeException(
                "Masih ditemukan role_label 'Dosen Pembimbing' (routes={$legacyRouteLabel}, steps={$legacyStepLabel})."
            );
        }
    }

    /**
     * Kriteria 5: seeds.sql memuat pendefinisian idempoten dan lengkap untuk document_types,
     * document_templates, document_template_versions, dan approval_routes.
     */
    public function testSeedsSqlHasCleanSeederDefinitions(): void {
        // 1. Memastikan INSERT document_types memiliki klausa ON CONFLICT (id) DO UPDATE SET yang mengupdate academic_unit_id
        if (!preg_match('/INSERT\s+INTO\s+document_types\b([^;]+);/i', $this->seedsSqlContent, $mDocTypes)) {
            throw new RuntimeException("Statement INSERT INTO document_types tidak ditemukan di seeds.sql.");
        }
        if (!str_contains($mDocTypes[1], 'academic_unit_id = EXCLUDED.academic_unit_id')) {
            throw new RuntimeException("ON CONFLICT (id) DO UPDATE SET document_types harus memperbarui academic_unit_id.");
        }

        // 2. Memastikan INSERT document_templates memuat 10 template
        if (!preg_match('/INSERT\s+INTO\s+document_templates\b([^;]+);/i', $this->seedsSqlContent, $mTmpl)) {
            throw new RuntimeException("Statement INSERT INTO document_templates tidak ditemukan di seeds.sql.");
        }
        for ($i = 1; $i <= 10; $i++) {
            if (!preg_match('/\(\s*' . $i . '\s*,/m', $mTmpl[1])) {
                throw new RuntimeException("Statement INSERT INTO document_templates harus memuat template ID {$i}.");
            }
        }

        // 3. Memastikan document_template_versions memuat 10 versi
        if (!preg_match('/INSERT\s+INTO\s+document_template_versions\b([^;]+);/i', $this->seedsSqlContent, $mVer)) {
            throw new RuntimeException("Statement INSERT INTO document_template_versions tidak ditemukan di seeds.sql.");
        }
        for ($i = 1; $i <= 10; $i++) {
            if (!preg_match('/\(\s*' . $i . '\s*,\s*' . $i . '\s*,/m', $mVer[1])) {
                throw new RuntimeException("Statement INSERT INTO document_template_versions harus memuat versi untuk template ID {$i}.");
            }
        }

        // 4. Memastikan approval_routes memuat langkah untuk document_type_id 1, 2, 3, 4, 6
        if (!preg_match('/INSERT\s+INTO\s+approval_routes\b([^;]+);/i', $this->seedsSqlContent, $mRoutes)) {
            throw new RuntimeException("Statement INSERT INTO approval_routes tidak ditemukan di seeds.sql.");
        }
        if (!str_contains($mRoutes[1], "'Kaprodi'") || !str_contains($mRoutes[1], "'Kajur'") || !str_contains($mRoutes[1], "'Dosen'")) {
            throw new RuntimeException("approval_routes harus memuat Kaprodi, Kajur, dan Dosen.");
        }
        if (str_contains($mRoutes[1], "'Dosen Pembimbing'")) {
            throw new RuntimeException("approval_routes tidak boleh lagi memuat role_label 'Dosen Pembimbing'.");
        }
    }
}
