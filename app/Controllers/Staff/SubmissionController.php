<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Helpers\Flash;
use App\Helpers\Session;

/**
 * Ajukan Dokumen (Staff TU) - sementara memakai data dummy.
 * Berkas: app/Controllers/Staff/SubmissionController.php
 *
 * Routes:
 *   GET  /staff/submissions/create      -> create()
 *   POST /staff/submissions/store       -> store()
 *   GET  /staff/submissions/applicants  -> applicants()   (JSON, pencarian pemohon)
 *
 * View: app/Views/staff/submissions/create.php
 * Belum terhubung ke database. Model App\Models\StaffSubmission menyusul.
 */
class SubmissionController extends Controller {
    private const REDIRECT_AFTER_STORE = '/staff/pengajuan-saya/dalam-proses';
    private const MAX_STEPS            = 8;
    private const MAX_FILE_BYTES       = 10 * 1024 * 1024;

    private const STAFF_ROLE_LABEL = [
        'admin_prodi'    => 'Admin Prodi',
        'admin_jurusan'  => 'Admin Jurusan',
        'admin_keuangan' => 'Admin Keuangan',
    ];

    // =========================================================================
    // GET /staff/submissions/create
    // =========================================================================
    public function create(Request $request, Response $response): void {
        $user        = Session::get('user') ?? [];
        $old         = Session::get('old_input', []);
        $errors      = Session::get('form_errors', []);
        $subjectType = in_array($old['subject_type'] ?? '', ['internal', 'mahasiswa', 'dosen'], true)
            ? $old['subject_type']
            : 'mahasiswa';

        $selectedApplicant = null;
        if ($subjectType !== 'internal' && !empty($old['applicant_id'])) {
            $selectedApplicant = $this->findApplicant((int) $old['applicant_id'], $subjectType);
        }

        $positions    = $this->dummyPositions();
        $validIds     = array_column($positions, 'id');
        $initialSteps = array_values(array_filter(
            $this->decodeSteps((string) ($old['route_steps'] ?? '')),
            static fn(array $s): bool => in_array($s['position_id'], $validIds, true)
        ));

        $this->render('staff.submissions.create', [
            'title'             => 'Ajukan Dokumen',
            'stylesheets'       => ['css/staff-submission.css'],
            'user'              => $user,
            'staff'             => [
                'name'       => $user['name'] ?? 'Staff TU',
                'role_label' => self::STAFF_ROLE_LABEL['admin_prodi'],
                'unit_name'  => 'Jurusan Teknik Informatika',
                'prodi_name' => 'Teknik Informatika',
            ],
            'templates'         => $this->dummyTemplates(),
            'positions'         => $positions,
            'initialSteps'      => $initialSteps,
            'subjectType'       => $subjectType,
            'selectedApplicant' => $selectedApplicant,
            'old'               => $old,
            'errors'            => $errors,
        ], 'staff');

        Session::remove('form_errors');
        Session::remove('old_input');
    }

    // =========================================================================
    // GET /staff/submissions/applicants?type=mahasiswa|dosen&q=...  (JSON)
    // =========================================================================
    public function applicants(Request $request, Response $response): void {
        $type = (string) $request->input('type');
        if (!in_array($type, ['mahasiswa', 'dosen'], true)) {
            $this->json(['items' => []]);
            return;
        }

        $q     = mb_strtolower(trim((string) $request->input('q')));
        $items = [];
        foreach ($this->dummyApplicants() as $a) {
            if ($a['type'] !== $type) {
                continue;
            }
            if ($q !== '' && !str_contains(mb_strtolower($a['name']), $q) && !str_contains(mb_strtolower($a['identity_number']), $q)) {
                continue;
            }
            $items[] = $this->applicantPayload($a);
        }

        $this->json(['items' => $items]);
    }

    // =========================================================================
    // POST /staff/submissions/store  (dummy: validasi saja, belum disimpan)
    // =========================================================================
    public function store(Request $request, Response $response): void {
        $body        = $request->getBody();
        $title       = trim((string) ($body['title'] ?? ''));
        $notes       = trim((string) ($body['notes'] ?? ''));
        $subjectType = (string) ($body['subject_type'] ?? '');
        $templateId  = (int) ($body['template_id'] ?? 0);
        $declaration = !empty($body['declaration']);
        $errors      = [];

        if ($title === '') {
            $errors['title'] = 'Perihal wajib diisi.';
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = 'Perihal maksimal 200 karakter.';
        }
        if (mb_strlen($notes) > 500) {
            $errors['notes'] = 'Catatan maksimal 500 karakter.';
        }
        if (!in_array($subjectType, ['internal', 'mahasiswa', 'dosen'], true)) {
            $errors['general'] = 'Jenis "Atas Nama" tidak valid.';
        }
        if (!$declaration) {
            $errors['declaration'] = 'Centang pernyataan sebelum mengajukan dokumen.';
        }

        if ($subjectType === 'mahasiswa' || $subjectType === 'dosen') {
            if ($this->findApplicant((int) ($body['applicant_id'] ?? 0), $subjectType) === null) {
                $errors['applicant_id'] = 'Pemohon wajib dipilih dari daftar.';
            }
        }

        if ($templateId > 0 && !$this->isDummyTemplate($templateId)) {
            $errors['template_id'] = 'Template tidak valid.';
        }

        $positions = [];
        foreach ($this->dummyPositions() as $p) {
            $positions[$p['id']] = $p;
        }
        $stepError = $this->validateSteps($this->decodeSteps((string) ($body['route_steps'] ?? '')), $positions);
        if ($stepError !== null) {
            $errors['route_steps'] = $stepError;
        }

        $file = $_FILES['document'] ?? null;
        if ($file === null || empty($file['tmp_name'])) {
            $errors['document'] = 'Harap unggah dokumen terlebih dahulu.';
        } else {
            $fileError = $this->checkPdf($file);
            if ($fileError !== null) {
                $errors['document'] = $fileError;
            }
        }

        if (!empty($errors)) {
            $this->backWithErrors($errors, $body);
            return;
        }

        Flash::set('success', 'Pengajuan "' . $title . '" diterima (dummy, belum tersimpan ke database).');
        $this->redirect(self::REDIRECT_AFTER_STORE);
    }

    // =========================================================================
    // Pembantu
    // =========================================================================

    private function backWithErrors(array $errors, array $body): void {
        Session::set('form_errors', $errors);
        Session::set('old_input', $body);
        $this->redirect('/staff/submissions/create');
    }

    /** @return array{id:int, name:string, type:string, identity_number:string, unit_name:string}|null */
    private function findApplicant(int $id, string $type): ?array {
        foreach ($this->dummyApplicants() as $a) {
            if ($a['id'] === $id && $a['type'] === $type) {
                return $this->applicantPayload($a);
            }
        }
        return null;
    }

    private function applicantPayload(array $a): array {
        return [
            'id'   => $a['id'],
            'name' => $a['name'],
            'meta' => $a['identity_number'] . ' · ' . $a['unit_name'],
        ];
    }

    private function isDummyTemplate(int $id): bool {
        foreach ($this->dummyTemplates() as $t) {
            if ($t['id'] === $id) {
                return true;
            }
        }
        return false;
    }

    /** Membaca JSON langkah dari form; hanya menerima position_id dan action yang valid. */
    private function decodeSteps(string $json): array {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        $steps = [];
        foreach ($data as $row) {
            if (!is_array($row) || !isset($row['position_id'], $row['action'])
                || !is_numeric($row['position_id'])
                || !in_array($row['action'], ['sign', 'approve'], true)) {
                return [];
            }
            $steps[] = ['position_id' => (int) $row['position_id'], 'action' => (string) $row['action']];
        }
        return $steps;
    }

    private function validateSteps(array $steps, array $positions): ?string {
        if (!$steps) {
            return 'Alur harus memiliki minimal 1 langkah.';
        }
        if (count($steps) > self::MAX_STEPS) {
            return 'Alur maksimal ' . self::MAX_STEPS . ' langkah.';
        }
        if (!in_array('sign', array_column($steps, 'action'), true)) {
            return 'Tambahkan minimal 1 langkah Tanda Tangan.';
        }
        if (count(array_unique(array_column($steps, 'position_id'))) !== count($steps)) {
            return 'Satu jabatan hanya boleh muncul sekali dalam alur.';
        }
        foreach ($steps as $s) {
            $pos = $positions[$s['position_id']] ?? null;
            if ($pos === null) {
                return 'Ada jabatan yang tidak valid untuk jurusan ini.';
            }
            if (empty($pos['holder_user_id'])) {
                return 'Jabatan ' . $pos['label'] . ' belum memiliki pemegang.';
            }
        }
        return null;
    }

    /** Validasi berkas saja (tidak disimpan). Mengembalikan pesan error, atau null bila valid. */
    private function checkPdf(array $file): ?string {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return 'Terjadi kesalahan saat mengunggah berkas.';
        }
        if (($file['size'] ?? 0) > self::MAX_FILE_BYTES) {
            return 'Ukuran berkas melebihi 10 MB.';
        }
        if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
            return 'Berkas harus berformat PDF.';
        }
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if ($mimeType !== 'application/pdf') {
            return 'Berkas harus berformat PDF.';
        }
        return null;
    }

    // =========================================================================
    // Data dummy
    // =========================================================================

    private function dummyPositions(): array {
        return [
            ['id' => 1, 'label' => 'Kaprodi Teknik Informatika', 'short_role' => 'Kaprodi', 'unit_name' => 'Teknik Informatika', 'holder_name' => 'Dr. Budi Santoso, M.Kom.', 'holder_user_id' => 101, 'marker' => 'ttd_kaprodi'],
            ['id' => 2, 'label' => 'Sekretaris Jurusan Teknik Informatika', 'short_role' => 'Sekretaris', 'unit_name' => 'Jurusan Teknik Informatika', 'holder_name' => 'Siti Rahayu, S.T., M.T.', 'holder_user_id' => 102, 'marker' => 'ttd_sekjur'],
            ['id' => 3, 'label' => 'Kajur Teknik Informatika', 'short_role' => 'Kajur', 'unit_name' => 'Jurusan Teknik Informatika', 'holder_name' => 'Ir. Andi Wijaya, M.T.', 'holder_user_id' => 103, 'marker' => 'ttd_kajur'],
            ['id' => 4, 'label' => 'Kaprodi Sistem Informasi', 'short_role' => 'Kaprodi', 'unit_name' => 'Sistem Informasi', 'holder_name' => null, 'holder_user_id' => null, 'marker' => 'ttd_kaprodi'],
        ];
    }

    private function dummyTemplates(): array {
        return [
            ['id' => 1, 'name' => 'Surat Permohonan Kunjungan Industri', 'scope_label' => 'Internal'],
            ['id' => 2, 'name' => 'Surat Peminjaman Laboratorium', 'scope_label' => 'Internal'],
        ];
    }

    private function dummyApplicants(): array {
        return [
            ['id' => 1, 'name' => 'Ahmad Fauzi', 'type' => 'mahasiswa', 'identity_number' => '2241720001', 'unit_name' => 'Teknik Informatika'],
            ['id' => 2, 'name' => 'Dewi Lestari', 'type' => 'mahasiswa', 'identity_number' => '2241720002', 'unit_name' => 'Teknik Informatika'],
            ['id' => 3, 'name' => 'Rizki Pratama', 'type' => 'mahasiswa', 'identity_number' => '2241720003', 'unit_name' => 'Sistem Informasi'],
            ['id' => 4, 'name' => 'Dr. Budi Santoso, M.Kom.', 'type' => 'dosen', 'identity_number' => '198501012010011001', 'unit_name' => 'Teknik Informatika'],
            ['id' => 5, 'name' => 'Siti Rahayu, S.T., M.T.', 'type' => 'dosen', 'identity_number' => '198703152012012002', 'unit_name' => 'Teknik Informatika'],
        ];
    }
}
