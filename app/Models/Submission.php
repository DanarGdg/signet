<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Model Submission — Menangani logika pengajuan dokumen baru oleh mahasiswa.
 * Berbeda dari Document (yang untuk tracking), Submission mengelola proses
 * pembuatan entri dokumen baru + file versi pertama + assignment staff/dosen.
 */
class Submission extends Model {
    protected string $table = 'documents';

    /**
     * Membuat dokumen baru (pengajuan).
     * Menjalankan transaksi: insert dokumen + insert versi file pertama + (opsional) insert notifikasi.
     *
     * @param array $data Data dokumen yang akan disimpan (termasuk user_id mahasiswa)
     * @param string $filePath Path file PDF yang sudah diupload
     * @param int $fileSize Ukuran file dalam byte
     * @return int|null ID dokumen yang baru dibuat, atau null jika gagal
     */
    public function createSubmission(array $data, string $filePath, int $fileSize): ?int {
        $this->db->beginTransaction();
        try {
            // 1. Ambil student_id dari user_id
            $stmtS = $this->db->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
            $stmtS->execute([$data['user_id']]);
            $studentId = $stmtS->fetchColumn();

            if (!$studentId) {
                throw new \Exception("Data profil mahasiswa tidak ditemukan.");
            }

            // 2. Generate kode pengajuan unik
            $submissionCode = $this->generateSubmissionCode($data['route_type'] ?? 'pejabat');

            // 3. Insert record dokumen utama
            $sqlDoc = "
                INSERT INTO {$this->table}
                    (submission_code, title, document_type_id, student_id, staff_id,
                     signer_id, on_behalf_type, route_type, status, current_step, notes, created_at, updated_at)
                VALUES
                    (:code, :title, :doc_type_id, :student_id, :staff_id,
                     :signer_id, 'student', :route_type, :status, :current_step, :notes, NOW(), NOW())
            ";
            $stmtDoc = $this->db->prepare($sqlDoc);
            $stmtDoc->execute([
                'code'         => $submissionCode,
                'title'        => $data['title'],
                'doc_type_id'  => $data['document_type_id'],
                'student_id'   => $studentId,
                'staff_id'     => $data['staff_id'] ?? null,
                'signer_id'    => $data['signer_id'] ?? null,
                'route_type'   => $data['route_type'],
                'status'       => $data['status'] ?? 'checking_staff',
                'current_step' => $data['current_step'] ?? 1,
                'notes'        => $data['notes'] ?? null,
            ]);
            $documentId = (int) $this->db->lastInsertId();

            // 4. Insert versi file pertama
            $sqlVer = "
                INSERT INTO document_versions
                    (document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at)
                VALUES
                    (:doc_id, 1, :file_path, :file_size, :user_id, 'Pengajuan pertama', 0, NOW())
            ";
            $stmtVer = $this->db->prepare($sqlVer);
            $stmtVer->execute([
                'doc_id'    => $documentId,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'user_id'   => $data['user_id'],
            ]);

            // 5. Insert notifikasi untuk mahasiswa
            $sqlNotif = "
                INSERT INTO notifications (user_id, document_id, title, message, is_read, created_at)
                VALUES (:user_id, :doc_id, :title, :msg, 0, NOW())
            ";
            $stmtNotif = $this->db->prepare($sqlNotif);
            $stmtNotif->execute([
                'user_id' => $data['user_id'],
                'doc_id'  => $documentId,
                'title'   => 'Dokumen berhasil diajukan',
                'msg'     => "Pengajuan \"{$data['title']}\" (kode: {$submissionCode}) telah diterima dan sedang diproses.",
            ]);

            $this->db->commit();
            return $documentId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[Submission::create] Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Mengambil data dokumen yang baru diajukan (untuk halaman sukses).
     */
    public function getSubmittedDocument(int $documentId): ?array {
        $sql = "
            SELECT d.*,
                   dt.name  AS document_type_name,
                   dt.category AS route_category,
                   st.name  AS assigned_staff_name,
                   l.name   AS target_signer_name,
                   au.name  AS academic_unit_name
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            JOIN students s ON d.student_id = s.id
            JOIN academic_units au ON s.academic_unit_id = au.id
            LEFT JOIN staff st ON d.staff_id = st.id
            LEFT JOIN lecturers l ON d.signer_id = l.id
            WHERE d.id = :id
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Generate kode pengajuan unik berformat:
     * - PGJ-{TAHUN}-{4 digit acak}  → untuk jalur pejabat
     * - LGS-{TAHUN}-{4 digit acak}  → untuk jalur langsung_dosen
     * - MND-{TAHUN}-{4 digit acak}  → untuk tanda_tangan_mandiri
     */
    private function generateSubmissionCode(string $routeType): string {
        $prefix = match($routeType) {
            'langsung_dosen'       => 'LGS',
            'tanda_tangan_mandiri' => 'MND',
            default                => 'PGJ',
        };
        $year   = date('Y');
        $suffix = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $code   = "{$prefix}-{$year}-{$suffix}";

        // Pastikan unik
        $check = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE submission_code = :code");
        $check->execute(['code' => $code]);
        if ((int) $check->fetchColumn() > 0) {
            // Coba lagi sekali
            $suffix = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $code   = "{$prefix}-{$year}-{$suffix}";
        }
        return $code;
    }
}

