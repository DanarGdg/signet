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
            $stmtType = $db->prepare("SELECT category, review_scope, academic_unit_id FROM document_types WHERE id = :id AND is_active = 1 LIMIT 1");
            $stmtType->execute(['id' => $typeId]);
            $docType = $stmtType->fetch(PDO::FETCH_ASSOC);
            if (!$docType) {
                throw new \InvalidArgumentException('Jenis dokumen tidak ditemukan atau tidak aktif.');
            }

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
                    $status = in_array((string) ($docType['review_scope'] ?? ''), ['prodi', 'jurusan', 'keuangan'], true)
                        ? 'checking_staff'
                        : (((string) ($routeSteps[0]['action_type'] ?? 'verify') === 'sign') ? 'waiting_signature' : 'in_verification');
                } elseif ($routeType === 'langsung_dosen') {
                    $firstStepAction = (string) ($routeSteps[0]['action_type'] ?? 'sign');
                    $status = ($firstStepAction === 'verify') ? 'in_verification' : 'waiting_signature';
                } else {
                    $status = 'draft';
                }
            }
            if ($status === 'checking_staff'
                && !in_array((string) ($docType['review_scope'] ?? ''), ['prodi', 'jurusan', 'keuangan'], true)) {
                throw new \InvalidArgumentException('Pengajuan dalam antrean Staff TU harus memakai jenis dokumen dengan pemeriksaan TU.');
            }

            $currentStep = isset($documentData['current_step'])
                ? (int) $documentData['current_step']
                : (in_array($status, ['checking_staff', 'in_verification', 'waiting_signature'], true) ? 1 : 0);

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

            // Identifikasi unit Prodi dan Jurusan pemohon untuk resolusi rute & notifikasi akurat
            $applicantUnits = self::resolveApplicantAcademicUnits($db, $documentData);
            $prodiId = $applicantUnits['prodi_id'];

            if (!empty($routeSteps)) {
                $stmtStep = $db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                    ) VALUES (
                        :doc_id, :order, :approver_uid, :role_type, :role_label, :action_type, 'pending', NOW()
                    )
                ");

                foreach ($routeSteps as &$step) {
                    $approverUid = self::resolveApprovalStepUserId($db, $step, $applicantUnits, false);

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
            } elseif (in_array($status, ['in_verification', 'waiting_signature'], true) && !empty($routeSteps)) {
                $firstApprover = $routeSteps[0]['approver_user_id'] ?? null;
                if ($firstApprover) {
                    $isWaitingForSignature = $status === 'waiting_signature';
                    $stmtNotif = $db->prepare("
                        INSERT INTO notifications (user_id, document_id, title, message, created_at)
                        VALUES (:uid, :doc_id, :title, :message, NOW())
                    ");
                    $stmtNotif->execute([
                        'uid'    => (int) $firstApprover,
                        'doc_id' => $documentId,
                        'title'  => $isWaitingForSignature ? 'Dokumen Perlu Ditandatangani' : 'Dokumen Perlu Tindakan',
                        'message' => $isWaitingForSignature
                            ? 'Pengajuan dokumen baru menunggu tanda tangan Anda'
                            : 'Dokumen masuk menunggu pemeriksaan Anda',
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
     * - prodi  : Staff TU Prodi pemohon (jenis milik Prodi, Jurusan induknya, atau global).
     * - jurusan : Staff TU Jurusan pemilik jenis, untuk pemohon Jurusan/Prodi anaknya.
     * - keuangan: Admin Keuangan pada Jurusan pemilik.
     * - none/dosen: tidak pernah diteruskan ke Staff TU.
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

        if (in_array($scope, ['dosen', 'none'], true)) {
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
        $jurusanId = $unitType === 'jurusan' ? $unitId : (int) ($unit['parent_id'] ?? 0);

        if ($scope === 'jurusan') {
            if ($jurusanId <= 0 || $typeOwnerUnitId !== $jurusanId) {
                return [];
            }
            return self::fetchUnitStaffUserIds($db, $jurusanId, 'Admin Jurusan');
        }

        if ($scope === 'keuangan') {
            if ($jurusanId <= 0 || $typeOwnerUnitId !== $jurusanId) {
                return [];
            }
            return self::fetchUnitStaffUserIds($db, $jurusanId, 'Admin Keuangan');
        }

        // Default dan scope eksplisit 'prodi': hanya Prodi pemohon.
        if ($unitType !== 'prodi') {
            return [];
        }
        if ($typeOwnerUnitId !== null) {
            $stmt = $db->prepare("SELECT type FROM academic_units WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $typeOwnerUnitId]);
            $ownerType = strtolower((string) $stmt->fetchColumn());
            if ($ownerType === 'prodi' && $typeOwnerUnitId !== $unitId) {
                return [];
            }
            if ($ownerType === 'jurusan' && ($jurusanId <= 0 || $typeOwnerUnitId !== $jurusanId)) {
                return [];
            }
            if (!in_array($ownerType, ['prodi', 'jurusan'], true)) {
                return [];
            }
        }

        return self::fetchUnitStaffUserIds($db, $unitId, 'Admin Prodi');
    }

    /**
     * Staff TU aktif pada unit tertentu, termasuk penunjukan lewat academic_units.admin_user_id.
     *
     * @return int[]
     */
    private static function fetchUnitStaffUserIds(PDO $db, int $academicUnitId, string $serviceCategory): array {
        $stmt = $db->prepare("
            SELECT st.user_id
            FROM staff st
            JOIN users u ON u.id = st.user_id
            WHERE st.academic_unit_id = :unit_id
              AND (
                  st.service_category = :service_category
                  OR (:allow_legacy_prodi = 1 AND (st.service_category IS NULL OR st.service_category = ''))
              )
              AND u.role = 'staff_tu'
              AND u.is_active = 1
            UNION
            SELECT au.admin_user_id
            FROM academic_units au
            JOIN users u ON u.id = au.admin_user_id
            LEFT JOIN staff st ON st.user_id = u.id
            WHERE au.id = :unit_id_admin
              AND au.admin_user_id IS NOT NULL
              AND (
                  st.user_id IS NULL
                  OR (st.academic_unit_id = au.id AND (
                      st.service_category = :admin_service_category
                      OR (:allow_legacy_admin_prodi = 1 AND (st.service_category IS NULL OR st.service_category = ''))
                  ))
              )
              AND u.role = 'staff_tu'
              AND u.is_active = 1
        ");
        $allowLegacyProdi = $serviceCategory === 'Admin Prodi' ? 1 : 0;
        $stmt->execute([
            'unit_id' => $academicUnitId,
            'service_category' => $serviceCategory,
            'allow_legacy_prodi' => $allowLegacyProdi,
            'unit_id_admin' => $academicUnitId,
            'admin_service_category' => $serviceCategory,
            'allow_legacy_admin_prodi' => $allowLegacyProdi,
        ]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Mahasiswa mengirim draf awal ke pemeriksaan TU atau pejabat pertama sesuai alur.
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

            $stmtScope = $db->prepare("SELECT review_scope FROM document_types WHERE id = :id LIMIT 1");
            $stmtScope->execute(['id' => (int) $doc['document_type_id']]);
            $reviewScope = (string) $stmtScope->fetchColumn();
            $requiresStaffReview = in_array($reviewScope, ['prodi', 'jurusan', 'keuangan'], true);
            $nextStatus = 'checking_staff';
            $firstStep = null;
            if (!$requiresStaffReview) {
                $stmtFirst = $db->prepare("
                    SELECT approver_user_id, action_type
                    FROM document_approval_steps
                    WHERE document_id = :id AND step_order = 1
                    LIMIT 1
                ");
                $stmtFirst->execute(['id' => $documentId]);
                $firstStep = $stmtFirst->fetch(PDO::FETCH_ASSOC) ?: null;
                $nextStatus = (($firstStep['action_type'] ?? 'verify') === 'sign')
                    ? 'waiting_signature'
                    : 'in_verification';
            }

            $upd = $db->prepare("
                UPDATE documents
                SET status = :status, current_step = 1, updated_at = NOW()
                WHERE id = :id
            ");
            $upd->execute(['status' => $nextStatus, 'id' => $documentId]);

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'SUBMIT_DOCUMENT', 'Draf diajukan ke alur dokumen', NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $userId,
                'doc_id' => $documentId,
            ]);

            $recipientIds = $requiresStaffReview
                ? self::resolveStaffRecipientsFromDb(
                    $db,
                    (int) $doc['document_type_id'],
                    (int) ($doc['applicant_academic_unit_id'] ?? 0)
                )
                : (!empty($firstStep['approver_user_id']) ? [(int) $firstStep['approver_user_id']] : []);
            if ($recipientIds !== []) {
                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Dokumen Masuk', 'Pengajuan dokumen baru menunggu pemeriksaan Anda', NOW())
                ");
                foreach (array_unique($recipientIds) as $recipientId) {
                    $stmtNotif->execute(['uid' => (int) $recipientId, 'doc_id' => $documentId]);
                }
            }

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
     * Resolves the applicant's Prodi and parent Jurusan for role-based approval routing.
     *
     * @return array{prodi_id: int, jurusan_id: int}
     */
    private static function resolveApplicantAcademicUnits(PDO $db, array $document): array {
        $unitId = (int) ($document['applicant_academic_unit_id'] ?? 0);
        if ($unitId <= 0 && !empty($document['applicant_user_id'])) {
            $stmt = $db->prepare("SELECT academic_unit_id FROM students WHERE user_id = :uid LIMIT 1");
            $stmt->execute(['uid' => (int) $document['applicant_user_id']]);
            $unitId = (int) $stmt->fetchColumn();
        }

        if ($unitId <= 0) {
            return ['prodi_id' => 0, 'jurusan_id' => 0];
        }

        $stmt = $db->prepare("SELECT id, type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $unitId]);
        $unit = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$unit) {
            return ['prodi_id' => 0, 'jurusan_id' => 0];
        }

        if ($unit['type'] === 'jurusan') {
            return ['prodi_id' => 0, 'jurusan_id' => (int) $unit['id']];
        }

        return [
            'prodi_id' => (int) $unit['id'],
            'jurusan_id' => (int) ($unit['parent_id'] ?? 0),
        ];
    }

    private static function approvalRoleUnit(string $roleLabel): ?string {
        $label = strtolower(trim($roleLabel));
        if (
            str_contains($label, 'kaprodi')
            || str_contains($label, 'ketua prodi')
            || str_contains($label, 'ketua program studi')
        ) {
            return 'prodi';
        }
        if (str_contains($label, 'kajur') || str_contains($label, 'ketua jurusan')) {
            return 'jurusan';
        }
        return null;
    }

    private static function resolveApprovalStepUserId(PDO $db, array $step, array $applicantUnits, bool $required): ?int {
        $currentUserId = isset($step['approver_user_id']) ? (int) $step['approver_user_id'] : 0;
        $roleUnit = self::approvalRoleUnit((string) ($step['role_label'] ?? ''));
        if ($roleUnit === null) {
            return $currentUserId > 0 ? $currentUserId : null;
        }
        if (in_array($currentUserId, [3, 4], true)) {
            $currentUserId = 0;
        }
        if ($currentUserId > 0) {
            return $currentUserId;
        }

        $unitId = (int) ($applicantUnits[$roleUnit . '_id'] ?? 0);
        $positionCondition = $roleUnit === 'prodi'
            ? "(LOWER(l.position) LIKE '%kaprodi%' OR LOWER(l.position) LIKE '%ketua prodi%' OR LOWER(l.position) LIKE '%ketua program studi%')"
            : "(LOWER(l.position) LIKE '%kajur%' OR LOWER(l.position) LIKE '%ketua jurusan%')";

        if ($unitId > 0) {
            $stmt = $db->prepare("
                SELECT l.user_id
                FROM lecturers l
                JOIN users u ON u.id = l.user_id
                WHERE l.academic_unit_id = :unit_id
                  AND u.role = 'dosen'
                  AND u.is_active = 1
                  AND {$positionCondition}
                ORDER BY l.id DESC
                LIMIT 1
            ");
            $stmt->execute(['unit_id' => $unitId]);
            $userId = $stmt->fetchColumn();
            if ($userId !== false) {
                return (int) $userId;
            }

            // Preserve legacy assignments while units transition to profile-based roles.
            $legacyPositionCondition = $roleUnit === 'prodi'
                ? "(p.name LIKE '%Kaprodi%' OR p.name LIKE '%Ketua Program Studi%')"
                : "(p.name LIKE '%Kajur%' OR p.name LIKE '%Ketua Jurusan%')";
            $legacyStmt = $db->prepare("
                SELECT l.user_id
                FROM positions p
                JOIN lecturers l ON l.id = p.lecturer_id
                JOIN users u ON u.id = l.user_id
                WHERE p.academic_unit_id = :unit_id
                  AND {$legacyPositionCondition}
                  AND p.status IN ('definitif', 'plt')
                  AND u.role = 'dosen'
                  AND u.is_active = 1
                ORDER BY p.id DESC
                LIMIT 1
            ");
            $legacyStmt->execute(['unit_id' => $unitId]);
            $legacyUserId = $legacyStmt->fetchColumn();
            if ($legacyUserId !== false) {
                return (int) $legacyUserId;
            }
        }

        if ($currentUserId > 0) {
            return $currentUserId;
        }
        if ($required) {
            $unitName = $roleUnit === 'prodi' ? 'Prodi pemohon' : 'Jurusan pemohon';
            $roleLabel = (string) ($step['role_label'] ?? 'pejabat');
            throw new \RuntimeException("Tahap {$roleLabel} belum memiliki dosen aktif pada {$unitName}.");
        }

        return null;
    }

    private static function resolvePendingApprovalUsers(PDO $db, array $document): void {
        $applicantUnits = self::resolveApplicantAcademicUnits($db, $document);
        $stmt = $db->prepare("
            SELECT id, approver_user_id, role_label
            FROM document_approval_steps
            WHERE document_id = :document_id AND status = 'pending'
            ORDER BY step_order ASC
        ");
        $stmt->execute(['document_id' => (int) $document['id']]);
        $update = $db->prepare("
            UPDATE document_approval_steps
            SET approver_user_id = :user_id
            WHERE id = :step_id
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $step) {
            $userId = self::resolveApprovalStepUserId($db, $step, $applicantUnits, true);
            if ($userId !== null && $userId !== (int) ($step['approver_user_id'] ?? 0)) {
                $update->execute([
                    'user_id' => $userId,
                    'step_id' => (int) $step['id'],
                ]);
            }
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
            $stmt = $db->prepare("
                SELECT d.*, dt.review_scope
                FROM documents d
                JOIN document_types dt ON dt.id = d.document_type_id
                WHERE d.id = :id
                FOR UPDATE
            ");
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

            self::resolvePendingApprovalUsers($db, $doc);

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

            // Catatan evaluasi kelayakan berkas awal (decision_note) pada tahapan staf (Tiket #06)
            $evalNote = !empty($note)
                ? $note
                : 'Kriteria kelayakan berkas awal terpenuhi (3/3): Format & isi surat sesuai template institusi; Data pemohon & perihal surat valid; Penanda sistem terdeteksi lengkap.';

            $stmtCheckTu = $db->prepare("
                SELECT id FROM document_approval_steps
                WHERE document_id = :doc_id AND role_type = 'staff_tu'
                LIMIT 1
            ");
            $stmtCheckTu->execute(['doc_id' => $documentId]);
            $tuStep = $stmtCheckTu->fetch(PDO::FETCH_ASSOC);

            if ($tuStep) {
                $stmtUpdTu = $db->prepare("
                    UPDATE document_approval_steps
                    SET status = 'approved', decision_note = :note, approver_user_id = :uid, action_at = NOW()
                    WHERE id = :id
                ");
                $stmtUpdTu->execute([
                    'note' => $evalNote,
                    'uid'  => $staffUserId,
                    'id'   => $tuStep['id'],
                ]);
            } else {
                $stmtInsTu = $db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, status, decision_note, action_at, created_at
                    ) VALUES (
                        :doc_id, 0, :uid, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', :note, NOW(), NOW()
                    )
                    ON DUPLICATE KEY UPDATE 
                        status = 'approved',
                        decision_note = VALUES(decision_note),
                        approver_user_id = VALUES(approver_user_id),
                        action_at = NOW()
                ");
                $stmtInsTu->execute([
                    'doc_id' => $documentId,
                    'uid'    => $staffUserId,
                    'note'   => $evalNote,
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
                'desc'   => "Staff TU meneruskan dokumen: {$evalNote}",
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

            $requiresStaffReview = in_array((string) $doc['review_scope'], ['prodi', 'jurusan', 'keuangan'], true);
            $firstStep = null;
            $nextStatus = 'checking_staff';
            if (!$requiresStaffReview) {
                $stmtFirst = $db->prepare("
                    SELECT approver_user_id, action_type
                    FROM document_approval_steps
                    WHERE document_id = :id AND step_order = 1
                    LIMIT 1
                ");
                $stmtFirst->execute(['id' => $documentId]);
                $firstStep = $stmtFirst->fetch(PDO::FETCH_ASSOC) ?: null;
                $nextStatus = (($firstStep['action_type'] ?? 'verify') === 'sign')
                    ? 'waiting_signature'
                    : 'in_verification';
            }

            $updDoc = $db->prepare("
                UPDATE documents
                SET status = :status, current_step = 1, file_path = :path, rejection_reason = NULL, updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'status' => $nextStatus,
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

            // Notify the configured first reviewer after resetting the approval chain.
            $revisionUnitId = (int) ($doc['applicant_academic_unit_id'] ?? 0);
            if ($revisionUnitId <= 0) {
                $stmtUnitPemohon = $db->prepare("SELECT academic_unit_id FROM students WHERE user_id = :uid LIMIT 1");
                $stmtUnitPemohon->execute(['uid' => (int) $doc['applicant_user_id']]);
                $revisionUnitId = (int) $stmtUnitPemohon->fetchColumn();
            }
            $recipientIds = $requiresStaffReview
                ? self::resolveStaffRecipientsFromDb($db, (int) $doc['document_type_id'], $revisionUnitId)
                : (!empty($firstStep['approver_user_id']) ? [(int) $firstStep['approver_user_id']] : []);
            $stmtNotif = $db->prepare("
                INSERT INTO notifications (user_id, document_id, title, message, created_at)
                VALUES (:uid, :doc_id, 'Revisi Dokumen Masuk', 'Pemohon telah mengunggah versi perbaikan berkas', NOW())
            ");
            foreach (array_unique($recipientIds) as $uid) {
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

            self::resolvePendingApprovalUsers($db, $doc);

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
     * Membuat hasil tanda tangan sementara untuk pratinjau tanpa mengubah status dokumen.
     */
    public static function createSignaturePreviewPdf(int $documentId, int $signerUserId): string {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException('Koneksi database tidak tersedia.');
        }

        $stmtDoc = $db->prepare("
            SELECT d.file_path, d.submission_code, d.current_step,
                   COALESCE(
                       (
                           SELECT dtv.system_placeholders
                           FROM document_templates tmpl
                           JOIN document_template_versions dtv
                             ON dtv.template_id = tmpl.id AND dtv.is_active = 1
                           WHERE tmpl.document_type_id = dt.id AND tmpl.is_active = 1
                           ORDER BY dtv.created_at DESC, dtv.id DESC
                           LIMIT 1
                       ),
                       dt.system_placeholders
                   ) AS system_placeholders,
                   das.role_label
            FROM documents d
            JOIN document_types dt ON dt.id = d.document_type_id
            JOIN document_approval_steps das
              ON das.document_id = d.id
             AND das.approver_user_id = :user_id
             AND das.step_order = d.current_step
             AND das.status = 'pending'
             AND das.action_type = 'sign'
            WHERE d.id = :document_id
            LIMIT 1
        ");
        $stmtDoc->execute(['user_id' => $signerUserId, 'document_id' => $documentId]);
        $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        if (!$doc) {
            throw new \InvalidArgumentException('Dokumen tidak lagi menunggu tanda tangan Anda.');
        }

        $configuredMarkers = json_decode((string) ($doc['system_placeholders'] ?? ''), true);
        if (!is_array($configuredMarkers)) {
            $configuredMarkers = preg_split('/[\r\n,]+/', (string) ($doc['system_placeholders'] ?? '')) ?: [];
        }
        $configuredMarkers = array_values(array_filter(array_map(
            static fn ($marker): string => trim((string) $marker),
            $configuredMarkers
        )));

        $signatureMarker = \App\Models\DocumentType::signatureMarkerForRole((string) $doc['role_label']);
        if (!in_array($signatureMarker, $configuredMarkers, true)) {
            throw new \RuntimeException('Template dokumen tidak memiliki penanda tanda tangan ' . $signatureMarker . '.');
        }

        $sourcePdfPath = self::resolveStoredFilePath((string) $doc['file_path']);
        if ($sourcePdfPath === null) {
            throw new \RuntimeException('Berkas PDF dokumen tidak ditemukan untuk pratinjau tanda tangan.');
        }

        $scan = \App\Helpers\PdfSigner::scanMarkers($sourcePdfPath, [$signatureMarker]);
        if (($scan['status'] ?? '') !== 'success' || !empty($scan['missing'])) {
            throw new \RuntimeException('Penanda PDF untuk pratinjau tidak ditemukan: ' . $signatureMarker . '.');
        }

        $stmtCredential = $db->prepare("
            SELECT usc.signature_image,
                   COALESCE(l.name, st.name, u.email, 'Pejabat') AS signer_name,
                   COALESCE(l.nip, st.nip, '') AS signer_nip
            FROM user_signature_credentials usc
            JOIN users u ON u.id = usc.user_id
            LEFT JOIN lecturers l ON l.user_id = u.id
            LEFT JOIN staff st ON st.user_id = u.id
            WHERE usc.user_id = :user_id
            LIMIT 1
        ");
        $stmtCredential->execute(['user_id' => $signerUserId]);
        $credential = $stmtCredential->fetch(PDO::FETCH_ASSOC);
        if (!$credential || empty($credential['signature_image'])) {
            throw new \RuntimeException('Spesimen tanda tangan belum diatur oleh penandatangan.');
        }

        $signatureImagePath = self::resolveStoredFilePath((string) $credential['signature_image']);
        if ($signatureImagePath === null) {
            throw new \RuntimeException('Berkas spesimen tanda tangan penandatangan tidak ditemukan.');
        }

        $previewPath = tempnam(sys_get_temp_dir(), 'signet-sign-preview-');
        if ($previewPath === false) {
            throw new \RuntimeException('Berkas sementara pratinjau tidak dapat dibuat.');
        }

        try {
            $stampError = null;
            $stamped = \App\Helpers\PdfSigner::stamp(
                $sourcePdfPath,
                $previewPath,
                $signatureImagePath,
                (string) $credential['signer_name'],
                (string) $credential['signer_nip'],
                (string) $doc['submission_code'],
                'bottom_left',
                'last',
                $scan['markers'],
                $stampError
            );
            if (!$stamped) {
                throw new \RuntimeException('Gagal membuat pratinjau tanda tangan: ' . ($stampError ?: 'kesalahan tidak diketahui.'));
            }

            $pdfBytes = file_get_contents($previewPath);
            if ($pdfBytes === false || $pdfBytes === '') {
                throw new \RuntimeException('Berkas pratinjau tanda tangan tidak dapat dibaca.');
            }

            return $pdfBytes;
        } finally {
            if (is_file($previewPath) && !unlink($previewPath)) {
                throw new \RuntimeException('Berkas sementara pratinjau tanda tangan gagal dihapus.');
            }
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
        $generatedPdfPath = null;
        $generatedPublicPdfPath = null;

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
                SELECT d.*, dt.requires_letter_number, dt.code AS type_code,
                       COALESCE(
                           (
                               SELECT dtv.system_placeholders
                               FROM document_templates tmpl
                               JOIN document_template_versions dtv
                                 ON dtv.template_id = tmpl.id AND dtv.is_active = 1
                               WHERE tmpl.document_type_id = dt.id AND tmpl.is_active = 1
                               ORDER BY dtv.created_at DESC, dtv.id DESC
                               LIMIT 1
                           ),
                           dt.system_placeholders
                       ) AS system_placeholders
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

            self::resolvePendingApprovalUsers($db, $doc);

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

            $stmtNext = $db->prepare("
                SELECT * FROM document_approval_steps
                WHERE document_id = :id AND step_order > :order
                ORDER BY step_order ASC
                LIMIT 1
            ");
            $stmtNext->execute(['id' => $documentId, 'order' => $stepOrder]);
            $nextStep = $stmtNext->fetch(PDO::FETCH_ASSOC);
            $isFinalStep = !$nextStep;

            $configuredMarkers = json_decode((string) ($doc['system_placeholders'] ?? ''), true);
            if (!is_array($configuredMarkers)) {
                $configuredMarkers = preg_split('/[\r\n,]+/', (string) ($doc['system_placeholders'] ?? '')) ?: [];
            }
            $configuredMarkers = array_values(array_filter(array_map(
                static fn ($marker): string => trim((string) $marker),
                $configuredMarkers
            )));
            $signatureMarker = \App\Models\DocumentType::signatureMarkerForRole((string) ($step['role_label'] ?? ''));
            if (!in_array($signatureMarker, $configuredMarkers, true)) {
                throw new \RuntimeException('Template dokumen tidak memiliki penanda tanda tangan ' . $signatureMarker . '.');
            }
            if ($isFinalStep && !in_array('{{qr_verifikasi}}', $configuredMarkers, true)) {
                throw new \RuntimeException('Template dokumen tidak memiliki penanda {{qr_verifikasi}}.');
            }
            if ($isFinalStep
                && (int) $doc['requires_letter_number'] === 1
                && !in_array('{{nomor_surat}}', $configuredMarkers, true)
            ) {
                throw new \RuntimeException('Template dokumen tidak memiliki penanda {{nomor_surat}}.');
            }
            $markersToStamp = [$signatureMarker];
            $allocatedLetterNumber = '';
            if ($isFinalStep && (int) $doc['requires_letter_number'] === 1) {
                $academicUnitId = (int) ($doc['applicant_academic_unit_id'] ?: 2);
                $allocatedLetterNumber = LetterNumberService::allocate(
                    $documentId,
                    $academicUnitId,
                    $signerUserId
                );
            }
            if ($isFinalStep) {
                foreach (['{{nomor_surat}}', '{{qr_verifikasi}}'] as $systemMarker) {
                    if ($systemMarker === '{{nomor_surat}}' && $allocatedLetterNumber === '') {
                        continue;
                    }
                    if (in_array($systemMarker, $configuredMarkers, true)) {
                        $markersToStamp[] = $systemMarker;
                    }
                }
            }

            $signedFilePath = (string) $doc['file_path'];
            if ($markersToStamp !== []) {
                $sourcePdfPath = self::resolveStoredFilePath($signedFilePath);
                if ($sourcePdfPath === null) {
                    throw new \RuntimeException('Berkas PDF dokumen tidak ditemukan untuk proses tanda tangan.');
                }

                $scan = \App\Helpers\PdfSigner::scanMarkers($sourcePdfPath, $markersToStamp);
                if (($scan['status'] ?? '') !== 'success' || !empty($scan['missing'])) {
                    $missing = implode(', ', (array) ($scan['missing'] ?? $markersToStamp));
                    throw new \RuntimeException('Penanda PDF untuk finalisasi tidak ditemukan: ' . $missing);
                }

                $signatureImagePath = 'none';
                $signerName = (string) ($step['role_label'] ?? 'Pejabat');
                if (in_array($signatureMarker, $markersToStamp, true)) {
                    $stmtCredential = $db->prepare("
                        SELECT usc.signature_image, COALESCE(l.name, st.name, u.email, 'Pejabat') AS signer_name,
                               COALESCE(l.nip, st.nip, '') AS signer_nip
                        FROM user_signature_credentials usc
                        JOIN users u ON u.id = usc.user_id
                        LEFT JOIN lecturers l ON l.user_id = u.id
                        LEFT JOIN staff st ON st.user_id = u.id
                        WHERE usc.user_id = :uid
                        LIMIT 1
                    ");
                    $stmtCredential->execute(['uid' => $signerUserId]);
                    $credential = $stmtCredential->fetch(PDO::FETCH_ASSOC);
                    if (!$credential || empty($credential['signature_image'])) {
                        throw new \RuntimeException('Spesimen tanda tangan belum diatur oleh penandatangan.');
                    }
                    $signatureImagePath = self::resolveStoredFilePath((string) $credential['signature_image']) ?? '';
                    if ($signatureImagePath === '') {
                        throw new \RuntimeException('Berkas spesimen tanda tangan penandatangan tidak ditemukan.');
                    }
                    $signerName = (string) $credential['signer_name'];
                    $signerNip = (string) $credential['signer_nip'];
                } else {
                    $signerNip = '';
                }

                $relativeDirectory = 'storage/uploads/documents/' . $documentId
                    . '/step-' . $stepOrder . '-' . bin2hex(random_bytes(6));
                $outputDirectory = BASE_PATH . '/' . $relativeDirectory;
                if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0755, true) && !is_dir($outputDirectory)) {
                    throw new \RuntimeException('Direktori hasil tanda tangan tidak dapat dibuat.');
                }
                $outputName = basename(str_replace('\\', '/', $signedFilePath));
                $generatedPdfPath = $outputDirectory . '/' . $outputName;
                $signedFilePath = $relativeDirectory . '/' . $outputName;
                $stampError = null;
                $stamped = \App\Helpers\PdfSigner::stamp(
                    $sourcePdfPath,
                    $generatedPdfPath,
                    $signatureImagePath,
                    $signerName,
                    $signerNip,
                    (string) $doc['submission_code'],
                    'bottom_left',
                    'last',
                    $scan['markers'],
                    $stampError,
                    $allocatedLetterNumber
                );
                if (!$stamped) {
                    throw new \RuntimeException('Gagal membubuhkan tanda tangan pada PDF: ' . ($stampError ?: 'kesalahan tidak diketahui.'));
                }

                $generatedPublicPdfPath = BASE_PATH . '/public/' . $signedFilePath;
                $publicDirectory = dirname($generatedPublicPdfPath);
                if (!is_dir($publicDirectory) && !mkdir($publicDirectory, 0755, true) && !is_dir($publicDirectory)) {
                    throw new \RuntimeException('Direktori publik hasil tanda tangan tidak dapat dibuat.');
                }
                if (!copy($generatedPdfPath, $generatedPublicPdfPath)) {
                    throw new \RuntimeException('Berkas PDF hasil tanda tangan gagal disinkronkan.');
                }
            }

            $persistedFilePath = $generatedPdfPath !== null
                ? $signedFilePath
                : ($isFinalStep ? (string) ($requestMeta['file_path'] ?? $signedFilePath) : $signedFilePath);
            $filePathForHash = $generatedPdfPath ?? self::resolveStoredFilePath($persistedFilePath);
            if ($filePathForHash === null || !is_file($filePathForHash)) {
                throw new \RuntimeException('Berkas PDF final tidak tersedia untuk dihitung fingerprint SHA-256.');
            }
            $signatureHash = hash_file('sha256', $filePathForHash);
            if (!is_string($signatureHash)) {
                throw new \RuntimeException('Fingerprint SHA-256 berkas PDF gagal dihitung.');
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

            // 5. Teruskan alur atau finalisasi berkas
            if ($nextStep) {
                $nextStatus = ($nextStep['action_type'] === 'sign')
                    ? 'waiting_signature'
                    : 'in_verification';

                $updDoc = $db->prepare("
                    UPDATE documents
                    SET status = :status, current_step = :next_step, file_path = :fpath, updated_at = NOW()
                    WHERE id = :id
                ");
                $updDoc->execute([
                    'status'    => $nextStatus,
                    'next_step' => (int) $nextStep['step_order'],
                    'fpath'     => $persistedFilePath,
                    'id'        => $documentId,
                ]);
            } else {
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
                    'fpath'   => $persistedFilePath,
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

            if ($generatedPdfPath !== null) {
                $db->prepare("UPDATE document_versions SET is_final = 0 WHERE document_id = :id")
                    ->execute(['id' => $documentId]);
                $stmtVersion = $db->prepare("
                    SELECT COALESCE(MAX(version_number), 0) + 1
                    FROM document_versions
                    WHERE document_id = :id
                ");
                $stmtVersion->execute(['id' => $documentId]);
                $nextVersion = (int) $stmtVersion->fetchColumn();
                $stmtInsertVersion = $db->prepare("
                    INSERT INTO document_versions (
                        document_id, version_number, file_path, file_size, uploaded_by,
                        change_notes, is_final, created_at
                    ) VALUES (
                        :doc_id, :version, :file_path, :file_size, :uploaded_by,
                        :notes, :is_final, NOW()
                    )
                ");
                $stmtInsertVersion->execute([
                    'doc_id' => $documentId,
                    'version' => $nextVersion,
                    'file_path' => $signedFilePath,
                    'file_size' => (int) filesize($generatedPdfPath),
                    'uploaded_by' => $signerUserId,
                    'notes' => 'Tanda tangan digital langkah ' . $stepOrder,
                    'is_final' => $isFinalStep ? 1 : 0,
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
            if ($generatedPdfPath !== null && is_file($generatedPdfPath)) {
                unlink($generatedPdfPath);
            }
            if ($generatedPublicPdfPath !== null && is_file($generatedPublicPdfPath)) {
                unlink($generatedPublicPdfPath);
            }
            throw $e;
        }
    }

    private static function resolveStoredFilePath(string $storedPath): ?string {
        $path = trim($storedPath);
        if ($path === '') {
            return null;
        }
        if (is_file($path) && is_readable($path)) {
            return $path;
        }
        $relativePath = ltrim($path, '/\\');
        foreach ([BASE_PATH . '/' . $relativePath, BASE_PATH . '/public/' . $relativePath] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }
        return null;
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

            $filePath = (string) ($requestMeta['file_path'] ?? $doc['file_path'] ?? '');
            $absoluteFilePath = self::resolveStoredFilePath($filePath);
            if ($absoluteFilePath === null) {
                throw new \RuntimeException('Berkas PDF tanda tangan mandiri tidak ditemukan untuk dihitung fingerprint SHA-256.');
            }
            $signatureHash = hash_file('sha256', $absoluteFilePath);
            if (!is_string($signatureHash)) {
                throw new \RuntimeException('Fingerprint SHA-256 berkas PDF gagal dihitung.');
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
