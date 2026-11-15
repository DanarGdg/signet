<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Model Submission
 * Bertanggung jawab atas penyimpanan dokumen pengajuan mahasiswa beserta versi berkasnya.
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
            $userId = (int) ($data['user_id'] ?? ($data['submitted_by'] ?? 1));
            $studentId = !empty($data['student_id']) ? (int) $data['student_id'] : null;
            if (!$studentId) {
                $stmtS = $this->db->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
                $stmtS->execute([$userId]);
                $studentId = (int) ($stmtS->fetchColumn() ?: 0);
            }

            if (!$studentId) {
                throw new \Exception("Data profil mahasiswa tidak ditemukan.");
            }

            // 2. Generate kode pengajuan unik
            $submissionCode = $this->generateSubmissionCode($data['route_type'] ?? 'pejabat');

            $staffId = !empty($data['staff_id']) ? (int) $data['staff_id'] : (!empty($data['assigned_staff_id']) ? (int) $data['assigned_staff_id'] : null);
            $signerId = !empty($data['signer_id']) ? (int) $data['signer_id'] : (!empty($data['target_signer_id']) ? (int) $data['target_signer_id'] : null);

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
                'staff_id'     => $staffId,
                'signer_id'    => $signerId,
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
                'user_id'   => $userId,
            ]);

            // 5. Otomatisasi generate verification_steps dari approval_routes
            $routeType = $data['route_type'] ?? 'pejabat';
            if ($routeType === 'pejabat') {
                $docTypeId = (int) $data['document_type_id'];
                $routeStmt = $this->db->prepare("
                    SELECT step_order, role_type, role_label, action_type, assigned_lecturer_id
                    FROM approval_routes
                    WHERE document_type_id = :type_id AND role_type != 'staff_tu'
                    ORDER BY step_order ASC
                ");
                $routeStmt->execute(['type_id' => $docTypeId]);
                $routes = $routeStmt->fetchAll();

                if (!empty($routes)) {
                    $insStep = $this->db->prepare("
                        INSERT INTO verification_steps 
                            (document_id, step_order, verifier_id, role_label, action_type, status, created_at)
                        VALUES 
                            (:doc_id, :step_order, :verifier_id, :role_label, :action_type, 'pending', NOW())
                    ");
                    $stepIdx = 1;
                    foreach ($routes as $r) {
                        $vId = !empty($r['assigned_lecturer_id']) ? (int) $r['assigned_lecturer_id'] : $signerId;
                        $insStep->execute([
                            'doc_id'      => $documentId,
                            'step_order'  => $stepIdx++,
                            'verifier_id' => $vId,
                            'role_label'  => $r['role_label'] ?: 'Verifikator',
                            'action_type' => $r['action_type'] ?: 'verify',
                        ]);
                    }
                }
            } elseif ($routeType === 'langsung_dosen' && $signerId) {
                $insStep = $this->db->prepare("
                    INSERT INTO verification_steps 
                        (document_id, step_order, verifier_id, role_label, action_type, status, created_at)
                    VALUES 
                        (:doc_id, 1, :verifier_id, 'Dosen Tujuan', 'sign', 'pending', NOW())
                ");
                $insStep->execute([
                    'doc_id'      => $documentId,
                    'verifier_id' => $signerId,
                ]);
            }

            // 6. Insert notifikasi untuk mahasiswa
            $sqlNotif = "
                INSERT INTO notifications (user_id, document_id, title, message, is_read, created_at)
                VALUES (:user_id, :doc_id, :title, :msg, 0, NOW())
            ";
            $stmtNotif = $this->db->prepare($sqlNotif);
            $stmtNotif->execute([
                'user_id' => $userId,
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
                   d.submission_code AS tracking_number,
                   s.user_id         AS submitted_by,
                   s.name            AS submitter_name,
                   dt.name           AS document_type_name,
                   dt.category       AS route_category,
                   st.name           AS assigned_staff_name,
                   l.name            AS target_signer_name,
                   au.name           AS academic_unit_name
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
        $row = $stmt->fetch();
        return $row ?: null;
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
