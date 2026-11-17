<?php
declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * Layanan State Machine Terpusat untuk Siklus Hidup Dokumen (ADR 0004).
 * Satu-satunya otoritas di seluruh sistem yang berhak memutasi status dokumen,
 * approval steps, signatures, letter_numbers, document_versions, serta notifications
 * dan audit_logs dalam transaksi database atomik.
 */
class DocumentWorkflow {

    /**
     * Pendaftaran draf pengajuan baru (Mahasiswa atau Staff TU).
     */
    public static function createSubmission(
        array $documentData,
        array $routeSteps,
        int $uploaderUserId,
        string $filePath,
        int $fileSize
    ): int {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $typeId = (int) ($documentData['document_type_id'] ?? 1);

            // Ambil master jenis dokumen untuk rute default & kategori jika belum diisi
            $stmtType = $db->prepare("SELECT category, academic_unit_id FROM document_types WHERE id = :id LIMIT 1");
            $stmtType->execute(['id' => $typeId]);
            $docType = $stmtType->fetch(PDO::FETCH_ASSOC);

            $routeType = $documentData['route_type'] ?? ($docType['category'] ?? 'pejabat');
            $applicantType = $documentData['applicant_type'] ?? 'mahasiswa';
            $createdBy = (int) ($documentData['created_by'] ?? $uploaderUserId);
            $applicantUserId = isset($documentData['applicant_user_id']) ? (int) $documentData['applicant_user_id'] : $createdBy;

            // Cari academic unit jika belum ada
            $academicUnitId = isset($documentData['applicant_academic_unit_id'])
                ? (int) $documentData['applicant_academic_unit_id']
                : null;

            if ($academicUnitId === null) {
                if ($applicantType === 'mahasiswa') {
                    $st = $db->prepare("SELECT academic_unit_id FROM students WHERE user_id = :uid LIMIT 1");
                    $st->execute(['uid' => $applicantUserId]);
                    $academicUnitId = ($col = $st->fetchColumn()) !== false ? (int)$col : null;
                } elseif ($applicantType === 'dosen') {
                    $st = $db->prepare("SELECT academic_unit_id FROM lecturers WHERE user_id = :uid LIMIT 1");
                    $st->execute(['uid' => $applicantUserId]);
                    $academicUnitId = ($col = $st->fetchColumn()) !== false ? (int)$col : null;
                } elseif ($applicantType === 'unit_internal') {
                    $st = $db->prepare("SELECT academic_unit_id FROM staff WHERE user_id = :uid LIMIT 1");
                    $st->execute(['uid' => $createdBy]);
                    $academicUnitId = ($col = $st->fetchColumn()) !== false ? (int)$col : null;
                }
            }

            // Status awal
            $status = $documentData['status'] ?? null;
            if ($status === null) {
                if ($routeType === 'pejabat') {
                    $status = 'checking_staff';
                } elseif ($routeType === 'langsung_dosen') {
                    $status = 'in_verification';
                } else {
                    $status = 'draft';
                }
            }

            $currentStep = isset($documentData['current_step'])
                ? (int) $documentData['current_step']
                : ($status === 'checking_staff' || $status === 'in_verification' ? 1 : 0);

            $submissionCode = $documentData['submission_code'] ?? null;
            if (empty($submissionCode)) {
                $prefix = ($routeType === 'tanda_tangan_mandiri') ? 'MND' : 'PGJ';
                $submissionCode = sprintf('%s-%s-%04d', $prefix, date('Y'), random_int(1000, 9999));
            }

            // 1. Simpan dokumen transaksi utama
            $stmtDoc = $db->prepare("
                INSERT INTO documents (
                    submission_code, title, subject, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step, file_path, notes, created_at, updated_at
                ) VALUES (
                    :sub_code, :title, :subject, :type_id, :created_by,
                    :app_type, :app_uid, :unit_id,
                    :route_type, :status, :cur_step, :file_path, :notes, NOW(), NOW()
                )
            ");
            $stmtDoc->execute([
                'sub_code'   => $submissionCode,
                'title'      => $documentData['title'] ?? 'Surat Permohonan',
                'subject'    => $documentData['subject'] ?? null,
                'type_id'    => $typeId,
                'created_by' => $createdBy,
                'app_type'   => $applicantType,
                'app_uid'    => $applicantUserId,
                'unit_id'    => $academicUnitId,
                'route_type' => $routeType,
                'status'     => $status,
                'cur_step'   => $currentStep,
                'file_path'  => $filePath,
                'notes'      => $documentData['notes'] ?? null,
            ]);

            $documentId = (int) $db->lastInsertId();

            // 2. Simpan versi berkas awal (v1) secara append-only
            $stmtVer = $db->prepare("
                INSERT INTO document_versions (
                    document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at
                ) VALUES (
                    :doc_id, 1, :file_path, :file_size, :uploaded_by, :change_notes, 0, NOW()
                )
            ");
            $stmtVer->execute([
                'doc_id'       => $documentId,
                'file_path'    => $filePath,
                'file_size'    => $fileSize,
                'uploaded_by'  => $uploaderUserId,
                'change_notes' => $documentData['change_notes'] ?? 'Pengajuan draf awal',
            ]);

            // 3. Salin tahapan persetujuan (route steps)
            if (empty($routeSteps) && $routeType !== 'tanda_tangan_mandiri') {
                $stmtBlueprint = $db->prepare("
                    SELECT step_order, assigned_user_id AS approver_user_id, role_type, role_label, action_type
                    FROM approval_routes
                    WHERE document_type_id = :type_id
                    ORDER BY step_order ASC
                ");
                $stmtBlueprint->execute(['type_id' => $typeId]);
                $routeSteps = $stmtBlueprint->fetchAll(PDO::FETCH_ASSOC);
            }

            // Identifikasi unit prodi dan jurusan pemohon untuk resolusi rute & notifikasi akurat
            $prodiId = (int) ($documentData['applicant_academic_unit_id'] ?? 0);
            $jurusanId = 0;
            if (!$prodiId && !empty($documentData['applicant_user_id'])) {
                $stmtMhs = $db->prepare("SELECT academic_unit_id FROM students WHERE user_id = :uid LIMIT 1");
                $stmtMhs->execute(['uid' => $documentData['applicant_user_id']]);
                $prodiId = (int) $stmtMhs->fetchColumn();
            }
            if ($prodiId > 0) {
                $stmtUnit = $db->prepare("SELECT id, type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
                $stmtUnit->execute(['id' => $prodiId]);
                $uRow = $stmtUnit->fetch(PDO::FETCH_ASSOC);
                if ($uRow) {
                    $jurusanId = ($uRow['type'] === 'jurusan') ? (int) $uRow['id'] : (int) ($uRow['parent_id'] ?? 0);
                }
            }

            if (!empty($routeSteps)) {
                $stmtStep = $db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                    ) VALUES (
                        :doc_id, :order, :approver_uid, :role_type, :role_label, :action_type, 'pending', NOW()
                    )
                ");

                foreach ($routeSteps as &$step) {
                    $approverUid = isset($step['approver_user_id']) ? (int) $step['approver_user_id'] : null;
                    $rLabel = strtolower((string)($step['role_label'] ?? ''));

                    // Resolusi dinamis pejabat (Kaprodi / Kajur) sesuai unit pemohon jika belum ditentukan
                    if (empty($approverUid) || $approverUid === 3 || $approverUid === 4) {
                        if (str_contains($rLabel, 'kaprodi') || str_contains($rLabel, 'program studi')) {
                            if ($prodiId > 0) {
                                $stmtK = $db->prepare("
                                    SELECT l.user_id
                                    FROM positions p
                                    JOIN lecturers l ON p.lecturer_id = l.id
                                    WHERE p.academic_unit_id = :unit_id
                                      AND (p.name LIKE '%Kaprodi%' OR p.name LIKE '%Ketua Program Studi%')
                                      AND p.status IN ('definitif', 'plt')
                                    LIMIT 1
                                ");
                                $stmtK->execute(['unit_id' => $prodiId]);
                                $foundUid = $stmtK->fetchColumn();
                                if ($foundUid) {
                                    $approverUid = (int) $foundUid;
                                }
                            }
                        } elseif (str_contains($rLabel, 'kajur') || str_contains($rLabel, 'jurusan')) {
                            if ($jurusanId > 0) {
                                $stmtJ = $db->prepare("
                                    SELECT l.user_id
                                    FROM positions p
                                    JOIN lecturers l ON p.lecturer_id = l.id
                                    WHERE p.academic_unit_id = :unit_id
                                      AND (p.name LIKE '%Kajur%' OR p.name LIKE '%Ketua Jurusan%')
                                      AND p.status IN ('definitif', 'plt')
                                    LIMIT 1
                                ");
                                $stmtJ->execute(['unit_id' => $jurusanId]);
                                $foundUid = $stmtJ->fetchColumn();
                                if ($foundUid) {
                                    $approverUid = (int) $foundUid;
                                }
                            }
                        }
                    }

                    $step['approver_user_id'] = $approverUid;

                    $stmtStep->execute([
                        'doc_id'       => $documentId,
                        'order'        => (int) $step['step_order'],
                        'approver_uid' => $approverUid,
                        'role_type'    => $step['role_type'] ?? 'verifikator',
                        'role_label'   => $step['role_label'] ?? 'Pemeriksa',
                        'action_type'  => $step['action_type'] ?? 'verify',
                    ]);
                }
                unset($step);
            }

            // 4. Notifikasi
            if ($status === 'checking_staff') {
                $staffUserIds = self::resolveStaffRecipientsFromDb($db, $typeId, $prodiId);

                // Kirim notifikasi ke penerima yang relevan tanpa duplikasi
                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, :title, :msg, NOW())
                ");
                foreach (array_unique($staffUserIds) as $uid) {
                    $stmtNotif->execute([
                        'uid'    => (int) $uid,
                        'doc_id' => $documentId,
                        'title'  => 'Dokumen Masuk',
                        'msg'    => 'Pengajuan dokumen baru: ' . ($documentData['title'] ?? $submissionCode),
                    ]);
                }
            } elseif ($status === 'in_verification' && !empty($routeSteps)) {
                $firstApprover = $routeSteps[0]['approver_user_id'] ?? null;
                if ($firstApprover) {
                    $stmtNotif = $db->prepare("
                        INSERT INTO notifications (user_id, document_id, title, message, created_at)
                        VALUES (:uid, :doc_id, 'Dokumen Perlu Tindakan', 'Dokumen masuk menunggu pemeriksaan Anda', NOW())
                    ");
                    $stmtNotif->execute([
                        'uid'    => (int) $firstApprover,
                        'doc_id' => $documentId,
                    ]);
                }
            }

            // 5. Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, created_at)
                VALUES (:uid, :doc_id, 'SUBMIT_DOCUMENT', :desc, :ip, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $uploaderUserId,
                'doc_id' => $documentId,
                'desc'   => "Pengajuan dokumen {$submissionCode}",
                'ip'     => $documentData['ip_address'] ?? '127.0.0.1',
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return $documentId;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Penerima notifikasi Staff TU untuk sebuah pengajuan, ditentukan oleh
     * review_scope jenis dokumen dan unit akademik pemohon.
     *
     * - prodi  : Staff TU Prodi pemohon (jenis milik Prodi itu atau global).
     * - jurusan: Staff TU Jurusan pemilik jenis, untuk pemohon Jurusan/Prodi anaknya.
     * - dosen  : tidak pernah diteruskan ke Staff TU.
     *
     * Tidak ada fallback global: bila cakupan tidak valid, kembalikan array kosong.
     *
     * @return int[]
     */
    public static function resolveStaffRecipients(int $documentTypeId, int $applicantAcademicUnitId): array {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            return [];
        }

        return self::resolveStaffRecipientsFromDb($db, $documentTypeId, $applicantAcademicUnitId);
    }

    /**
     * @return int[]
     */
    private static function resolveStaffRecipientsFromDb(PDO $db, int $documentTypeId, int $applicantAcademicUnitId): array {
        if ($documentTypeId <= 0 || $applicantAcademicUnitId <= 0) {
            return [];
        }

        $stmt = $db->prepare("SELECT review_scope, academic_unit_id FROM document_types WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $documentTypeId]);
        $type = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$type) {
            return [];
        }

        $scope = strtolower(trim((string) ($type['review_scope'] ?? '')));
        $typeOwnerUnitId = ($type['academic_unit_id'] !== null) ? (int) $type['academic_unit_id'] : null;

        if ($scope === 'dosen') {
            return [];
        }

        $stmt = $db->prepare("SELECT id, type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $applicantAcademicUnitId]);
        $unit = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$unit) {
            return [];
        }

        $unitId = (int) $unit['id'];
        $unitType = strtolower((string) $unit['type']);

        if ($scope === 'jurusan') {
            $jurusanId = $unitType === 'jurusan' ? $unitId : (int) ($unit['parent_id'] ?? 0);
            if ($jurusanId <= 0 || $typeOwnerUnitId !== $jurusanId) {
                return [];
            }
            return self::fetchUnitStaffUserIds($db, $jurusanId);
        }

        // Default dan scope eksplisit 'prodi': hanya Prodi pemohon.
        if ($unitType !== 'prodi') {
            return [];
        }
        if ($typeOwnerUnitId !== null && $typeOwnerUnitId !== $unitId) {
            return [];
        }

        return self::fetchUnitStaffUserIds($db, $unitId);
    }

    /**
     * Staff TU aktif pada unit tertentu, termasuk penunjukan lewat academic_units.admin_user_id.
     *
     * @return int[]
     */
    private static function fetchUnitStaffUserIds(PDO $db, int $academicUnitId): array {
        $stmt = $db->prepare("
            SELECT st.user_id
            FROM staff st
            JOIN users u ON u.id = st.user_id
            WHERE st.academic_unit_id = :unit_id
              AND u.role = 'staff_tu'
              AND u.is_active = 1
            UNION
            SELECT au.admin_user_id
            FROM academic_units au
            JOIN users u ON u.id = au.admin_user_id
            WHERE au.id = :unit_id_admin
              AND au.admin_user_id IS NOT NULL
              AND u.role = 'staff_tu'
              AND u.is_active = 1
        ");
        $stmt->execute(['unit_id' => $academicUnitId, 'unit_id_admin' => $academicUnitId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Mahasiswa mengirim draf awal ke pemeriksaan Staff TU (draft -> checking_staff).
     */
    public static function submitDraft(int $documentId, int $userId): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }
            if ($doc['status'] !== 'draft') {
                throw new \RuntimeException("Dokumen tidak dalam status draft (status saat ini: {$doc['status']}).");
            }

            $upd = $db->prepare("
                UPDATE documents
                SET status = 'checking_staff', current_step = 1, updated_at = NOW()
                WHERE id = :id
            ");
            $upd->execute(['id' => $documentId]);

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'SUBMIT_DOCUMENT', 'Draf diajukan ke antrean pemeriksaan staf', NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $userId,
                'doc_id' => $documentId,
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Staff TU memeriksa dan meneruskan draf ke verifikator/penandatangan.
     */
    public static function forwardByStaff(
        int $documentId,
        int $staffUserId,
        ?array $customizedSteps = null,
        ?string $note = null
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }
            if (!in_array($doc['status'], ['checking_staff', 'draft'], true)) {
                throw new \RuntimeException("Dokumen tidak dalam status checking_staff (status saat ini: {$doc['status']}).");
            }

            $isCustomized = (int) ($doc['is_route_customized'] ?? 0);

            // Kustomisasi tahapan oleh Staff TU jika diberikan (ADR 0003)
            if ($customizedSteps !== null && !empty($customizedSteps)) {
                $isCustomized = 1;
                $del = $db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id AND status = 'pending'");
                $del->execute(['id' => $documentId]);

                $ins = $db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                    ) VALUES (
                        :doc_id, :order, :approver_uid, :role_type, :role_label, :action_type, 'pending', NOW()
                    )
                ");

                foreach ($customizedSteps as $st) {
                    $ins->execute([
                        'doc_id'       => $documentId,
                        'order'        => (int) $st['step_order'],
                        'approver_uid' => isset($st['approver_user_id']) ? (int) $st['approver_user_id'] : null,
                        'role_type'    => $st['role_type'] ?? 'verifikator',
                        'role_label'   => $st['role_label'] ?? 'Pemeriksa',
                        'action_type'  => $st['action_type'] ?? 'verify',
                    ]);
                }
            }

            // Cari langkah pertama untuk menentukan status (in_verification vs waiting_signature)
            $stmtStep1 = $db->prepare("
                SELECT * FROM document_approval_steps
                WHERE document_id = :id AND step_order = 1
                LIMIT 1
            ");
            $stmtStep1->execute(['id' => $documentId]);
            $step1 = $stmtStep1->fetch(PDO::FETCH_ASSOC);

            $nextStatus = ($step1 && ($step1['action_type'] ?? '') === 'sign')
                ? 'waiting_signature'
                : 'in_verification';

            $upd = $db->prepare("
                UPDATE documents
                SET status = :status, current_step = 1, is_route_customized = :is_custom, updated_at = NOW()
                WHERE id = :id
            ");
            $upd->execute([
                'status'    => $nextStatus,
                'is_custom' => $isCustomized,
                'id'        => $documentId,
            ]);

            // Notifikasi ke verifikator / penandatangan langkah 1
            if ($step1 && !empty($step1['approver_user_id'])) {
                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Dokumen Masuk', 'Dokumen diteruskan oleh Staff TU ke antrean Anda', NOW())
                ");
                $stmtNotif->execute([
                    'uid'    => (int) $step1['approver_user_id'],
                    'doc_id' => $documentId,
                ]);
            }

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'FORWARD_DOCUMENT', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $staffUserId,
                'doc_id' => $documentId,
                'desc'   => $note ? "Staff TU meneruskan dokumen: {$note}" : 'Staff TU meneruskan dokumen ke Verifikator',
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Staff TU mengembalikan draf ke mahasiswa untuk perbaikan berkas.
     */
    public static function returnForRevisionByStaff(
        int $documentId,
        int $staffUserId,
        string $reason
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            $updDoc = $db->prepare("
                UPDATE documents
                SET status = 'revision_needed', rejection_reason = :reason, updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'reason' => $reason,
                'id'     => $documentId,
            ]);

            $updStep = $db->prepare("
                UPDATE document_approval_steps
                SET status = 'rejected', rejection_reason = :reason, action_at = NOW()
                WHERE document_id = :id AND status = 'pending'
            ");
            $updStep->execute([
                'reason' => $reason,
                'id'     => $documentId,
            ]);

            // Notifikasi ke pembuat dokumen
            $targetUserId = (int) ($doc['applicant_user_id'] ?: $doc['created_by']);
            $stmtNotif = $db->prepare("
                INSERT INTO notifications (user_id, document_id, title, message, created_at)
                VALUES (:uid, :doc_id, 'Permintaan Revisi Dokumen', :msg, NOW())
            ");
            $stmtNotif->execute([
                'uid'    => $targetUserId,
                'doc_id' => $documentId,
                'msg'    => "Dokumen Anda memerlukan perbaikan: {$reason}",
            ]);

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'REQUEST_REVISION', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $staffUserId,
                'doc_id' => $documentId,
                'desc'   => "Staff TU meminta revisi: {$reason}",
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mahasiswa mengunggah versi perbaikan draf (append-only ke document_versions).
     */
    public static function submitRevision(
        int $documentId,
        int $studentUserId,
        string $filePath,
        int $fileSize,
        ?string $notes = null
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }
            if ($doc['status'] !== 'revision_needed') {
                throw new \RuntimeException("Dokumen tidak dalam status revisi (status saat ini: {$doc['status']}).");
            }

            // Hitung nomor versi berkas berikutnya (append-only)
            $stmtVer = $db->prepare("
                SELECT COALESCE(MAX(version_number), 0) + 1
                FROM document_versions
                WHERE document_id = :id
            ");
            $stmtVer->execute(['id' => $documentId]);
            $nextVersion = (int) $stmtVer->fetchColumn();

            // Insert versi berkas baru
            $stmtInsVer = $db->prepare("
                INSERT INTO document_versions (
                    document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at
                ) VALUES (
                    :doc_id, :ver, :path, :size, :uploader, :notes, 0, NOW()
                )
            ");
            $stmtInsVer->execute([
                'doc_id'   => $documentId,
                'ver'      => $nextVersion,
                'path'     => $filePath,
                'size'     => $fileSize,
                'uploader' => $studentUserId,
                'notes'    => $notes ?? "Unggah revisi versi {$nextVersion}",
            ]);

            // Kembalikan status dokumen ke checking_staff dan reset rejection_reason ke NULL
            $updDoc = $db->prepare("
                UPDATE documents
                SET status = 'checking_staff', file_path = :path, rejection_reason = NULL, updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'path' => $filePath,
                'id'   => $documentId,
            ]);

            // Reset approval steps menjadi pending kembali
            $updStep = $db->prepare("
                UPDATE document_approval_steps
                SET status = 'pending', rejection_reason = NULL, action_at = NULL, decision_note = NULL
                WHERE document_id = :id
            ");
            $updStep->execute(['id' => $documentId]);

            // Notifikasi ke Staff TU yang berwenang atas jenis & unit pemohon
            $revisionUnitId = (int) ($doc['applicant_academic_unit_id'] ?? 0);
            if ($revisionUnitId <= 0) {
                $stmtUnitPemohon = $db->prepare("SELECT academic_unit_id FROM students WHERE user_id = :uid LIMIT 1");
                $stmtUnitPemohon->execute(['uid' => (int) $doc['applicant_user_id']]);
                $revisionUnitId = (int) $stmtUnitPemohon->fetchColumn();
            }
            $staffUserIds = self::resolveStaffRecipientsFromDb(
                $db,
                (int) $doc['document_type_id'],
                $revisionUnitId
            );

            $stmtNotif = $db->prepare("
                INSERT INTO notifications (user_id, document_id, title, message, created_at)
                VALUES (:uid, :doc_id, 'Revisi Dokumen Masuk', 'Pemohon telah mengunggah versi perbaikan berkas', NOW())
            ");
            foreach (array_unique($staffUserIds) as $uid) {
                $stmtNotif->execute([
                    'uid'    => (int) $uid,
                    'doc_id' => $documentId,
                ]);
            }

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'REUPLOAD_REVISION', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $studentUserId,
                'doc_id' => $documentId,
                'desc'   => "Mahasiswa mengunggah versi berkas {$nextVersion} perbaikan",
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Verifikator (Dosen) menyetujui langkah tahapan (ACC).
     */
    public static function approveStep(
        int $documentId,
        int $stepOrder,
        int $approverUserId,
        ?string $decisionNote = null
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            // Ambil tahapan saat ini
            $stmtStep = $db->prepare("
                SELECT * FROM document_approval_steps
                WHERE document_id = :id AND step_order = :order
                FOR UPDATE
            ");
            $stmtStep->execute(['id' => $documentId, 'order' => $stepOrder]);
            $step = $stmtStep->fetch(PDO::FETCH_ASSOC);

            if (!$step) {
                throw new \InvalidArgumentException("Langkah persetujuan urutan {$stepOrder} tidak ditemukan.");
            }

            // Mutasi status tahapan
            $updStep = $db->prepare("
                UPDATE document_approval_steps
                SET status = 'approved', action_at = NOW(), decision_note = :note
                WHERE id = :id
            ");
            $updStep->execute([
                'note' => $decisionNote ?? 'Disetujui oleh verifikator',
                'id'   => $step['id'],
            ]);

            // Cari tahapan berikutnya
            $stmtNext = $db->prepare("
                SELECT * FROM document_approval_steps
                WHERE document_id = :id AND step_order > :order
                ORDER BY step_order ASC
                LIMIT 1
            ");
            $stmtNext->execute(['id' => $documentId, 'order' => $stepOrder]);
            $nextStep = $stmtNext->fetch(PDO::FETCH_ASSOC);

            if ($nextStep) {
                $nextStatus = ($nextStep['action_type'] === 'sign')
                    ? 'waiting_signature'
                    : 'in_verification';

                $updDoc = $db->prepare("
                    UPDATE documents
                    SET status = :status, current_step = :next_step, updated_at = NOW()
                    WHERE id = :id
                ");
                $updDoc->execute([
                    'status'    => $nextStatus,
                    'next_step' => (int) $nextStep['step_order'],
                    'id'        => $documentId,
                ]);

                // Notifikasi ke pejabat berikutnya
                if (!empty($nextStep['approver_user_id'])) {
                    $stmtNotif = $db->prepare("
                        INSERT INTO notifications (user_id, document_id, title, message, created_at)
                        VALUES (:uid, :doc_id, 'Dokumen Perlu Tindakan', 'Dokumen melangkah ke antrean Anda', NOW())
                    ");
                    $stmtNotif->execute([
                        'uid'    => (int) $nextStep['approver_user_id'],
                        'doc_id' => $documentId,
                    ]);
                }
            } else {
                // Tidak ada langkah berikutnya
                $updDoc = $db->prepare("
                    UPDATE documents
                    SET status = 'signed', updated_at = NOW()
                    WHERE id = :id
                ");
                $updDoc->execute(['id' => $documentId]);
            }

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'APPROVE_VERIFICATION', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $approverUserId,
                'doc_id' => $documentId,
                'desc'   => "Verifikator menyetujui langkah {$stepOrder}",
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Verifikator / Penandatangan mengembalikan dokumen untuk revisi.
     */
    public static function requestRevisionByApprover(
        int $documentId,
        int $stepOrder,
        int $approverUserId,
        string $reason
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            $updStep = $db->prepare("
                UPDATE document_approval_steps
                SET status = 'rejected', rejection_reason = :reason, action_at = NOW()
                WHERE document_id = :id AND step_order = :order
            ");
            $updStep->execute([
                'reason' => $reason,
                'id'     => $documentId,
                'order'  => $stepOrder,
            ]);

            $updDoc = $db->prepare("
                UPDATE documents
                SET status = 'revision_needed', rejection_reason = :reason, updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'reason' => $reason,
                'id'     => $documentId,
            ]);

            // Notifikasi ke pembuat dokumen
            $targetUserId = (int) ($doc['applicant_user_id'] ?: $doc['created_by']);
            $stmtNotif = $db->prepare("
                INSERT INTO notifications (user_id, document_id, title, message, created_at)
                VALUES (:uid, :doc_id, 'Permintaan Revisi Dokumen', :msg, NOW())
            ");
            $stmtNotif->execute([
                'uid'    => $targetUserId,
                'doc_id' => $documentId,
                'msg'    => "Pemeriksa meminta revisi: {$reason}",
            ]);

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'REQUEST_REVISION', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $approverUserId,
                'doc_id' => $documentId,
                'desc'   => "Pemeriksa meminta revisi: {$reason}",
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Penolakan mutlak dokumen oleh Verifikator / Penandatangan / Staff TU (terminal).
     */
    public static function rejectDocument(
        int $documentId,
        int $actorUserId,
        string $reason,
        ?int $stepOrder = null
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            if ($stepOrder !== null) {
                $updStep = $db->prepare("
                    UPDATE document_approval_steps
                    SET status = 'rejected', rejection_reason = :reason, action_at = NOW()
                    WHERE document_id = :id AND step_order = :order
                ");
                $updStep->execute([
                    'reason' => $reason,
                    'id'     => $documentId,
                    'order'  => $stepOrder,
                ]);
            }

            $updDoc = $db->prepare("
                UPDATE documents
                SET status = 'rejected', rejection_reason = :reason, updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'reason' => $reason,
                'id'     => $documentId,
            ]);

            // Notifikasi ke pembuat dokumen
            $targetUserId = (int) ($doc['applicant_user_id'] ?: $doc['created_by']);
            $stmtNotif = $db->prepare("
                INSERT INTO notifications (user_id, document_id, title, message, created_at)
                VALUES (:uid, :doc_id, 'Pengajuan Dokumen Ditolak', :msg, NOW())
            ");
            $stmtNotif->execute([
                'uid'    => $targetUserId,
                'doc_id' => $documentId,
                'msg'    => "Pengajuan dokumen Anda ditolak secara permanen: {$reason}",
            ]);

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'REJECT_DOCUMENT', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $actorUserId,
                'doc_id' => $documentId,
                'desc'   => "Dokumen ditolak permanen: {$reason}",
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Penandatangan akhir membubuhkan tanda tangan digital & alokasi nomor surat resmi.
     */
    public static function signStep(
        int $documentId,
        int $stepOrder,
        int $signerUserId,
        string $pin,
        string $signatureHash,
        array $requestMeta = []
    ): string {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            // 1. Verifikasi PIN keamanan tanda tangan (ADR 0005)
            $stmtPin = $db->prepare("
                SELECT pin_hash
                FROM user_signature_credentials
                WHERE user_id = :uid
                LIMIT 1
            ");
            $stmtPin->execute(['uid' => $signerUserId]);
            $pinHash = $stmtPin->fetchColumn();

            if (!$pinHash || !password_verify($pin, (string)$pinHash)) {
                throw new \InvalidArgumentException("PIN keamanan tanda tangan tidak valid.");
            }

            // 2. Ambil data dokumen & langkah persetujuan
            $stmtDoc = $db->prepare("
                SELECT d.*, dt.requires_letter_number, dt.code AS type_code
                FROM documents d
                JOIN document_types dt ON dt.id = d.document_type_id
                WHERE d.id = :id
                FOR UPDATE
            ");
            $stmtDoc->execute(['id' => $documentId]);
            $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            $stmtStep = $db->prepare("
                SELECT * FROM document_approval_steps
                WHERE document_id = :id AND step_order = :order
                FOR UPDATE
            ");
            $stmtStep->execute(['id' => $documentId, 'order' => $stepOrder]);
            $step = $stmtStep->fetch(PDO::FETCH_ASSOC);

            if (!$step) {
                throw new \InvalidArgumentException("Langkah persetujuan urutan {$stepOrder} tidak ditemukan.");
            }

            // 3. Mutasi status tahapan persetujuan menjadi approved
            $updStep = $db->prepare("
                UPDATE document_approval_steps
                SET status = 'approved', action_at = NOW(), decision_note = :note
                WHERE id = :id
            ");
            $updStep->execute([
                'note' => $requestMeta['decision_note'] ?? 'Disahkan dan ditandatangani digital',
                'id'   => $step['id'],
            ]);

            // Titik simulasi kegagalan untuk uji Atomic Rollback
            if (!empty($requestMeta['simulate_failure'])) {
                throw new \RuntimeException("Simulasi kegagalan atomik sistem pada langkah tanda tangan.");
            }

            // 4. Pembubuhan bukti tanda tangan elektronik (ADR 0005)
            $stmtSig = $db->prepare("
                INSERT INTO signatures (
                    document_id, user_id, document_approval_step_id, signature_type,
                    signature_hash, signed_at, ip_address, user_agent
                ) VALUES (
                    :doc_id, :uid, :step_id, 'digital',
                    :hash, NOW(), :ip, :ua
                )
            ");
            $stmtSig->execute([
                'doc_id'  => $documentId,
                'uid'     => $signerUserId,
                'step_id' => $step['id'],
                'hash'    => $signatureHash,
                'ip'      => $requestMeta['ip_address'] ?? '127.0.0.1',
                'ua'      => $requestMeta['user_agent'] ?? 'CLI/SIGNET',
            ]);

            // 5. Cek apakah ada langkah lanjutan berikutnya
            $stmtNext = $db->prepare("
                SELECT * FROM document_approval_steps
                WHERE document_id = :id AND step_order > :order
                ORDER BY step_order ASC
                LIMIT 1
            ");
            $stmtNext->execute(['id' => $documentId, 'order' => $stepOrder]);
            $nextStep = $stmtNext->fetch(PDO::FETCH_ASSOC);

            $allocatedLetterNumber = '';

            if ($nextStep) {
                $nextStatus = ($nextStep['action_type'] === 'sign')
                    ? 'waiting_signature'
                    : 'in_verification';

                $updDoc = $db->prepare("
                    UPDATE documents
                    SET status = :status, current_step = :next_step, updated_at = NOW()
                    WHERE id = :id
                ");
                $updDoc->execute([
                    'status'    => $nextStatus,
                    'next_step' => (int) $nextStep['step_order'],
                    'id'        => $documentId,
                ]);
            } else {
                // TAHAPAN FINAL: Alokasi nomor surat jika jenis dokumen mewajibkannya (ADR 0004)
                if ((int)$doc['requires_letter_number'] === 1) {
                    $academicUnitId = (int) ($doc['applicant_academic_unit_id'] ?: 2);
                    $allocatedLetterNumber = LetterNumberService::allocate(
                        $documentId,
                        $academicUnitId,
                        $signerUserId
                    );
                }

                $signedFilePath = $requestMeta['file_path'] ?? $doc['file_path'];

                // Finalisasi status dokumen
                $updDoc = $db->prepare("
                    UPDATE documents
                    SET status = 'signed',
                        letter_number = COALESCE(NULLIF(:let_num, ''), letter_number),
                        file_path = :fpath,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $updDoc->execute([
                    'let_num' => $allocatedLetterNumber,
                    'fpath'   => $signedFilePath,
                    'id'      => $documentId,
                ]);

                // Tandai versi berkas terkini sebagai final (is_final = 1)
                $updVer = $db->prepare("
                    UPDATE document_versions
                    SET is_final = 1
                    WHERE document_id = :id
                      AND version_number = (
                          SELECT max_v FROM (
                              SELECT MAX(version_number) AS max_v
                              FROM document_versions
                              WHERE document_id = :id2
                          ) sub
                      )
                ");
                $updVer->execute([
                    'id'  => $documentId,
                    'id2' => $documentId,
                ]);

                // Notifikasi ke pemohon bahwa dokumen selesai disahkan
                $targetUserId = (int) ($doc['applicant_user_id'] ?: $doc['created_by']);
                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Dokumen Telah Ditandatangani', 'Surat Anda telah selesai disahkan dan siap diunduh.', NOW())
                ");
                $stmtNotif->execute([
                    'uid'    => $targetUserId,
                    'doc_id' => $documentId,
                ]);
            }

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, user_agent, created_at)
                VALUES (:uid, :doc_id, 'SIGN_DIGITAL', :desc, :ip, :ua, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $signerUserId,
                'doc_id' => $documentId,
                'desc'   => "Penandatangan membubuhkan tanda tangan digital pada langkah {$stepOrder}",
                'ip'     => $requestMeta['ip_address'] ?? '127.0.0.1',
                'ua'     => $requestMeta['user_agent'] ?? 'CLI/SIGNET',
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return $allocatedLetterNumber;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Eksekusi tanda tangan mandiri (self-sign) langsung final tanpa alur verifikasi.
     */
    public static function executeSelfSign(
        int $documentId,
        int $userId,
        string $pin,
        string $signatureHash,
        array $requestMeta = []
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            // Verifikasi PIN keamanan (ADR 0005)
            $stmtPin = $db->prepare("
                SELECT pin_hash
                FROM user_signature_credentials
                WHERE user_id = :uid
                LIMIT 1
            ");
            $stmtPin->execute(['uid' => $userId]);
            $pinHash = $stmtPin->fetchColumn();

            if (!$pinHash || !password_verify($pin, (string)$pinHash)) {
                throw new \InvalidArgumentException("PIN keamanan tanda tangan tidak valid.");
            }

            $stmtDoc = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmtDoc->execute(['id' => $documentId]);
            $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            // Pembubuhan bukti tanda tangan mandiri
            $stmtSig = $db->prepare("
                INSERT INTO signatures (
                    document_id, user_id, document_approval_step_id, signature_type,
                    signature_hash, signed_at, ip_address, user_agent
                ) VALUES (
                    :doc_id, :uid, NULL, 'self_sign',
                    :hash, NOW(), :ip, :ua
                )
            ");
            $stmtSig->execute([
                'doc_id'  => $documentId,
                'uid'     => $userId,
                'hash'    => $signatureHash,
                'ip'      => $requestMeta['ip_address'] ?? '127.0.0.1',
                'ua'      => $requestMeta['user_agent'] ?? 'CLI/SIGNET',
            ]);

            // Finalisasi dokumen mandiri
            $filePath = $requestMeta['file_path'] ?? $doc['file_path'];
            $updDoc = $db->prepare("
                UPDATE documents
                SET status = 'signed', file_path = :path, updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'path' => $filePath,
                'id'   => $documentId,
            ]);

            // Tandai versi berkas sebagai final
            $updVer = $db->prepare("
                UPDATE document_versions
                SET is_final = 1
                WHERE document_id = :id
                  AND version_number = (
                      SELECT max_v FROM (
                          SELECT MAX(version_number) AS max_v
                          FROM document_versions
                          WHERE document_id = :id2
                      ) sub
                  )
            ");
            $updVer->execute([
                'id'  => $documentId,
                'id2' => $documentId,
            ]);

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, user_agent, created_at)
                VALUES (:uid, :doc_id, 'SELF_SIGN', 'Pengguna melakukan tanda tangan mandiri', :ip, :ua, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $userId,
                'doc_id' => $documentId,
                'ip'     => $requestMeta['ip_address'] ?? '127.0.0.1',
                'ua'     => $requestMeta['user_agent'] ?? 'CLI/SIGNET',
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Pembuat dokumen menarik kembali pengajuan sebelum diproses.
     */
    public static function withdraw(
        int $documentId,
        int $creatorUserId,
        string $reason
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $stmtDoc = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmtDoc->execute(['id' => $documentId]);
            $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            if (in_array($doc['status'], ['signed', 'rejected', 'withdrawn'], true)) {
                throw new \RuntimeException("Dokumen dalam status final ({$doc['status']}) tidak dapat ditarik kembali.");
            }

            $updDoc = $db->prepare("
                UPDATE documents
                SET status = 'withdrawn', rejection_reason = :reason, updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'reason' => $reason,
                'id'     => $documentId,
            ]);

            // Batalkan tahapan yang masih pending
            $updStep = $db->prepare("
                UPDATE document_approval_steps
                SET status = 'rejected', rejection_reason = :reason, action_at = NOW()
                WHERE document_id = :id AND status = 'pending'
            ");
            $updStep->execute([
                'reason' => $reason,
                'id'     => $documentId,
            ]);

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'WITHDRAW_DOCUMENT', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $creatorUserId,
                'doc_id' => $documentId,
                'desc'   => "Pembuat dokumen menarik pengajuan: {$reason}",
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
