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
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $typeId = (int) ($documentData['document_type_id'] ?? 1);

            // Ambil master jenis dokumen untuk rute default & kategori jika belum diisi
            $stmtType = $db->prepare("SELECT category, review_scope, academic_unit_id FROM document_types WHERE id = :id LIMIT 1");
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
                    if (($docType['review_scope'] ?? '') === 'none') {
                        $firstStepAction = (string) ($routeSteps[0]['action_type'] ?? 'verify');
                        $status = ($firstStepAction === 'sign') ? 'waiting_signature' : 'in_verification';
                    } else {
                        $status = 'checking_staff';
                    }
                } elseif ($routeType === 'langsung_dosen') {
                    $firstStepAction = (string) ($routeSteps[0]['action_type'] ?? 'sign');
                    $status = ($firstStepAction === 'verify') ? 'in_verification' : 'waiting_signature';
                } else {
                    $status = 'draft';
                }
            }
            if ($status === 'checking_staff'
                && !in_array((string) ($docType['review_scope'] ?? ''), ['prodi', 'jurusan'], true)) {
                throw new \InvalidArgumentException('Pengajuan dalam antrean Staff TU harus memakai jenis dokumen dengan scope Prodi atau Jurusan.');
            }

            $currentStep = isset($documentData['current_step'])
                ? (int) $documentData['current_step']
                : (in_array($status, ['checking_staff', 'in_verification', 'waiting_signature'], true) ? 1 : 0);

            $explicitSubmissionCode = !empty($documentData['submission_code']) ? (string) $documentData['submission_code'] : null;
            $hasLetterNumberMarker = !empty($documentData['has_letter_number_marker']) ? 1 : 0;
            $prefix = ($routeType === 'tanda_tangan_mandiri') ? 'MND' : 'PGJ';

            // 1. Simpan dokumen transaksi utama (dengan retry SAVEPOINT aman bila Kode Pengajuan otomatis bertabrakan)
            $stmtDoc = $db->prepare("
                INSERT INTO documents (
                    submission_code, title, subject, document_type_id, created_by,
                    applicant_type, applicant_user_id, applicant_academic_unit_id,
                    route_type, status, current_step, has_letter_number_marker, file_path, notes, created_at, updated_at
                ) VALUES (
                    :sub_code, :title, :subject, :type_id, :created_by,
                    :app_type, :app_uid, :unit_id,
                    :route_type, :status, :cur_step, :has_letter_number_marker, :file_path, :notes, NOW(), NOW()
                )
                RETURNING id
            ");

            $documentId = 0;
            $submissionCode = '';
            $maxAttempts = $explicitSubmissionCode !== null ? 1 : 10;

            for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
                if ($explicitSubmissionCode !== null) {
                    $submissionCode = $explicitSubmissionCode;
                } elseif ($attempt < 5) {
                    $submissionCode = sprintf('%s-%s-%04d', $prefix, date('Y'), random_int(1000, 9999));
                } else {
                    $submissionCode = sprintf('%s-%s-%s', $prefix, date('Y'), strtoupper(bin2hex(random_bytes(3))));
                }

                $useSavepoint = ($explicitSubmissionCode === null);
                if ($useSavepoint) {
                    $db->exec('SAVEPOINT sp_insert_doc_code');
                }

                try {
                    $stmtDoc->execute([
                        'sub_code'   => $submissionCode,
                        'title'      => $documentData['title'] ?? 'Surat Permohonan',
                        'subject'    => $documentData['subject'] ?? null,
                        'type_id'    => $typeId,
                        'created_by' => $createdBy,
                        'app_type'   => $applicantType,
                        'app_uid'    => $applicantUserId,
                        'unit_id'    => $academicUnitId,
                        'route_type'    => $routeType,
                        'status'        => $status,
                        'cur_step'      => $currentStep,
                        'has_letter_number_marker' => $hasLetterNumberMarker,
                        'file_path'     => $filePath,
                        'notes'      => $documentData['notes'] ?? null,
                    ]);
                    $documentId = (int) $stmtDoc->fetchColumn();
                    if ($useSavepoint) {
                        $db->exec('RELEASE SAVEPOINT sp_insert_doc_code');
                    }
                    break;
                } catch (\PDOException $pdoEx) {
                    if ($useSavepoint) {
                        $db->exec('ROLLBACK TO SAVEPOINT sp_insert_doc_code');
                        $db->exec('RELEASE SAVEPOINT sp_insert_doc_code');
                    }
                    $isCodeCollision = $useSavepoint
                        && $pdoEx->getCode() === '23505'
                        && (str_contains($pdoEx->getMessage(), 'submission_code') || str_contains($pdoEx->getMessage(), 'documents_submission_code_key'));
                    if ($isCodeCollision && $attempt < $maxAttempts - 1) {
                        continue;
                    }
                    throw $pdoEx;
                }
            }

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
            $stmtScope = $db->prepare("SELECT review_scope FROM document_types WHERE id = :id LIMIT 1");
            $stmtScope->execute(['id' => $typeId]);
            $reviewScope = (string) ($stmtScope->fetchColumn() ?: 'none');
            $hasStaffTuStep = in_array($status, ['checking_staff', 'draft'], true)
                && in_array($reviewScope, ['prodi', 'jurusan'], true)
                && !in_array($routeType, ['langsung_dosen', 'tanda_tangan_mandiri'], true);

            if (empty($routeSteps) && $routeType !== 'tanda_tangan_mandiri') {
                $sqlBlueprint = "
                    SELECT step_order, assigned_user_id AS approver_user_id, role_type, role_label, action_type, signature_marker
                    FROM approval_routes
                    WHERE document_type_id = :type_id
                      AND role_type != 'staff_tu'
                    ORDER BY step_order ASC
                ";
                $stmtBlueprint = $db->prepare($sqlBlueprint);
                $stmtBlueprint->execute(['type_id' => $typeId]);
                $routeSteps = $stmtBlueprint->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($routeSteps)) {
                    $signRawMarkers = [];
                    if ($routeType === 'pejabat') {
                        foreach ($routeSteps as $rStep) {
                            if (($rStep['action_type'] ?? '') === 'sign') {
                                $signRawMarkers[] = $rStep['signature_marker'] ?? null;
                            }
                        }
                    }
                    $resolvedBlueprintMarkers = $routeType === 'pejabat'
                        ? \App\Models\DocumentType::assignNumberedSignatureMarkers($signRawMarkers)
                        : [];
                    $blueprintSignIdx = 0;

                    foreach ($routeSteps as $idx => &$rStep) {
                        $rStep['step_order'] = $idx + 1;
                        if ($routeType === 'pejabat') {
                            $rStep['signature_marker'] = (($rStep['action_type'] ?? '') === 'sign')
                                ? ($resolvedBlueprintMarkers[$blueprintSignIdx++] ?? null)
                                : null;
                        }
                    }
                    unset($rStep);
                }
            } elseif (!empty($routeSteps)) {
                $routeSteps = array_values(array_filter(
                    $routeSteps,
                    static fn (array $s): bool => ($s['role_type'] ?? '') !== 'staff_tu'
                ));
            }

            // Identifikasi unit Prodi dan Jurusan pemohon untuk resolusi rute & notifikasi akurat
            $applicantUnits = self::resolveApplicantAcademicUnits($db, array_merge($documentData, [
                'applicant_type'             => $applicantType,
                'applicant_user_id'          => $applicantUserId,
                'created_by'                 => $createdBy,
                'applicant_academic_unit_id' => $academicUnitId,
            ]));
            $prodiId = $applicantUnits['prodi_id'];
            $targetStaffUnitId = $prodiId > 0
                ? $prodiId
                : ($applicantUnits['jurusan_id'] > 0 ? $applicantUnits['jurusan_id'] : (int) ($academicUnitId ?? 0));

            // Persistensi langkah Staff TU (step_order = 0) sejak pengajuan untuk jalur pejabat (prodi/jurusan)
            if ($hasStaffTuStep) {
                $stmtTuStep = $db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
                    ) VALUES (
                        :doc_id, 0, NULL, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', NOW()
                    )
                ");
                $stmtTuStep->execute(['doc_id' => $documentId]);
            }

            if (!empty($routeSteps)) {
                $stmtStep = $db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at
                    ) VALUES (
                        :doc_id, :order, :approver_uid, :role_type, :role_label, :action_type, :signature_marker, 'pending', NOW()
                    )
                ");

                foreach ($routeSteps as &$step) {
                    $approverUid = self::resolveApprovalStepUserId($db, $step, $applicantUnits, false);

                    $step['approver_user_id'] = $approverUid;
                    $actionType = (string) ($step['action_type'] ?? 'verify');
                    $rawMarker = isset($step['signature_marker']) ? strtolower(trim((string) $step['signature_marker'])) : '';
                    $signatureMarker = ($actionType === 'sign' && $rawMarker !== '') ? $rawMarker : null;
                    $step['signature_marker'] = $signatureMarker;

                    $stmtStep->execute([
                        'doc_id'           => $documentId,
                        'order'            => (int) $step['step_order'],
                        'approver_uid'     => $approverUid,
                        'role_type'        => $step['role_type'] ?? 'verifikator',
                        'role_label'       => $step['role_label'] ?? 'Pemeriksa',
                        'action_type'      => $actionType,
                        'signature_marker' => $signatureMarker,
                    ]);
                }
                unset($step);
            }

            // 4. Notifikasi
            if ($status === 'checking_staff') {
                $staffUserIds = self::resolveStaffRecipientsFromDb($db, $typeId, $targetStaffUnitId);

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
            if ($jurusanId <= 0 || ($typeOwnerUnitId !== null && $typeOwnerUnitId !== $jurusanId)) {
                return [];
            }
            return self::fetchUnitStaffUserIds($db, $jurusanId, 'Admin Jurusan');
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
                  OR (:allow_keuangan = 1 AND st.service_category = 'Admin Keuangan')
                  OR (:allow_legacy_prodi = 1 AND (
                      st.service_category IS NULL
                      OR st.service_category = ''
                      OR LOWER(st.service_category) LIKE 'layanan akademik%'
                  ))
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
                      OR (:allow_keuangan_admin = 1 AND st.service_category = 'Admin Keuangan')
                      OR (:allow_legacy_admin_prodi = 1 AND (
                          st.service_category IS NULL
                          OR st.service_category = ''
                          OR LOWER(st.service_category) LIKE 'layanan akademik%'
                      ))
                  ))
              )
              AND u.role = 'staff_tu'
              AND u.is_active = 1
        ");
        $allowLegacyProdi = $serviceCategory === 'Admin Prodi' ? 1 : 0;
        $allowKeuangan = $serviceCategory === 'Admin Jurusan' ? 1 : 0;
        $stmt->execute([
            'unit_id'                  => $academicUnitId,
            'service_category'         => $serviceCategory,
            'allow_keuangan'           => $allowKeuangan,
            'allow_legacy_prodi'       => $allowLegacyProdi,
            'unit_id_admin'            => $academicUnitId,
            'admin_service_category'   => $serviceCategory,
            'allow_keuangan_admin'     => $allowKeuangan,
            'allow_legacy_admin_prodi' => $allowLegacyProdi,
        ]);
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
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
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
     * Resolves the applicant's Prodi and parent Jurusan for role-based approval routing.
     *
     * @return array{prodi_id: int, jurusan_id: int}
     */
    private static function resolveApplicantAcademicUnits(PDO $db, array $document): array {
        $unitId = (int) ($document['applicant_academic_unit_id'] ?? 0);
        if ($unitId <= 0) {
            $applicantType = strtolower(trim((string) ($document['applicant_type'] ?? '')));
            $applicantUid = (int) ($document['applicant_user_id'] ?? 0);
            $createdBy = (int) ($document['created_by'] ?? 0);

            $lookupUnit = static function (string $table, int $uid) use ($db): int {
                if ($uid <= 0) {
                    return 0;
                }
                $stmt = $db->prepare("SELECT academic_unit_id FROM {$table} WHERE user_id = :uid LIMIT 1");
                $stmt->execute(['uid' => $uid]);
                return (int) $stmt->fetchColumn();
            };

            if ($applicantType === 'mahasiswa') {
                $unitId = $lookupUnit('students', $applicantUid);
            } elseif ($applicantType === 'dosen') {
                $unitId = $lookupUnit('lecturers', $applicantUid);
            } elseif ($applicantType === 'unit_internal') {
                $unitId = $lookupUnit('staff', $applicantUid > 0 ? $applicantUid : $createdBy);
                if ($unitId <= 0 && $createdBy > 0 && $createdBy !== $applicantUid) {
                    $unitId = $lookupUnit('staff', $createdBy);
                }
            } else {
                $unitId = $lookupUnit('students', $applicantUid);
                if ($unitId <= 0) {
                    $unitId = $lookupUnit('lecturers', $applicantUid);
                }
                if ($unitId <= 0) {
                    $unitId = $lookupUnit('staff', $applicantUid > 0 ? $applicantUid : $createdBy);
                }
            }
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
            || str_contains($label, 'kepala prodi')
            || str_contains($label, 'kepala program studi')
        ) {
            return 'prodi';
        }
        if (str_contains($label, 'sekjur') || str_contains($label, 'sekretaris jurusan')) {
            return 'sekjur';
        }
        if (
            str_contains($label, 'kajur')
            || str_contains($label, 'ketua jurusan')
            || str_contains($label, 'kepala jurusan')
        ) {
            return 'jurusan';
        }
        return null;
    }

    private static function resolveApprovalStepUserId(PDO $db, array $step, array $applicantUnits, bool $required): ?int {
        $currentUserId = isset($step['approver_user_id']) ? (int) $step['approver_user_id'] : 0;
        $roleKey = self::approvalRoleUnit((string) ($step['role_label'] ?? ''));
        if ($roleKey === null) {
            return $currentUserId > 0 ? $currentUserId : null;
        }
        if ($currentUserId > 0) {
            return $currentUserId;
        }

        $unitKey = $roleKey === 'prodi' ? 'prodi' : 'jurusan';
        $unitId = (int) ($applicantUnits[$unitKey . '_id'] ?? 0);

        if ($roleKey === 'prodi') {
            $positionsCondition = "(LOWER(p.name) LIKE '%kaprodi%' OR LOWER(p.name) LIKE '%ketua prodi%' OR LOWER(p.name) LIKE '%ketua program studi%' OR LOWER(p.name) LIKE '%kepala prodi%' OR LOWER(p.name) LIKE '%kepala program studi%')";
            $lecturerCondition = "(LOWER(l.position) LIKE '%kaprodi%' OR LOWER(l.position) LIKE '%ketua prodi%' OR LOWER(l.position) LIKE '%ketua program studi%' OR LOWER(l.position) LIKE '%kepala prodi%' OR LOWER(l.position) LIKE '%kepala program studi%')";
        } elseif ($roleKey === 'sekjur') {
            $positionsCondition = "(LOWER(p.name) LIKE '%sekjur%' OR LOWER(p.name) LIKE '%sekretaris jurusan%')";
            $lecturerCondition = "(LOWER(l.position) LIKE '%sekjur%' OR LOWER(l.position) LIKE '%sekretaris jurusan%')";
        } else {
            $positionsCondition = "(LOWER(p.name) LIKE '%kajur%' OR LOWER(p.name) LIKE '%ketua jurusan%' OR LOWER(p.name) LIKE '%kepala jurusan%')";
            $lecturerCondition = "(LOWER(l.position) LIKE '%kajur%' OR LOWER(l.position) LIKE '%ketua jurusan%' OR LOWER(l.position) LIKE '%kepala jurusan%')";
        }

        if ($unitId > 0) {
            // 1. Prioritaskan tabel positions berdasarkan academic_unit_id target
            $posStmt = $db->prepare("
                SELECT l.user_id
                FROM positions p
                JOIN lecturers l ON l.id = p.lecturer_id
                JOIN users u ON u.id = l.user_id
                WHERE p.academic_unit_id = :unit_id
                  AND {$positionsCondition}
                  AND p.status IN ('definitif', 'plt')
                  AND u.role = 'dosen'
                  AND u.is_active = 1
                ORDER BY p.id DESC
                LIMIT 1
            ");
            $posStmt->execute(['unit_id' => $unitId]);
            $posUserId = $posStmt->fetchColumn();
            if ($posUserId !== false) {
                return (int) $posUserId;
            }

            // 2. Fallback ke kolom teks lecturers.position
            $stmt = $db->prepare("
                SELECT l.user_id
                FROM lecturers l
                JOIN users u ON u.id = l.user_id
                WHERE l.academic_unit_id = :unit_id
                  AND u.role = 'dosen'
                  AND u.is_active = 1
                  AND {$lecturerCondition}
                ORDER BY l.id DESC
                LIMIT 1
            ");
            $stmt->execute(['unit_id' => $unitId]);
            $userId = $stmt->fetchColumn();
            if ($userId !== false) {
                return (int) $userId;
            }
        }

        if ($currentUserId > 0) {
            return $currentUserId;
        }
        if ($required) {
            $unitName = $unitKey === 'prodi' ? 'Prodi pemohon' : 'Jurusan pemohon';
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
     * Memvalidasi kecocokan 1-ke-1 antara langkah Tanda Tangan pending dan penanda visible pada PDF aktif,
     * dengan memisahkan langkah approved yang penandanya sudah tertutup sebagai hidden_markers.
     *
     * @param string[] $pendingBoundMarkers
     * @param string[] $approvedBoundMarkers
     */
    public static function validatePdfSignatureMarkers(
        string $filePath,
        array $pendingBoundMarkers,
        array $approvedBoundMarkers = [],
        bool $requireAllPdfMarkersBound = false,
        bool $failClosedOnMissingPdf = false
    ): void {
        $absPdfPath = self::resolveStoredFilePath($filePath);
        if ($absPdfPath === null || !is_file($absPdfPath)) {
            if ($failClosedOnMissingPdf) {
                throw new \RuntimeException(
                    'Berkas PDF dokumen tidak ditemukan atau gagal diakses. Unggah perbaikan berkas atau tolak pengajuan sebelum meneruskan dokumen.'
                );
            }
            return;
        }

        $markerScan = \App\Helpers\PdfSigner::discoverSignatureMarkers($absPdfPath);
        if (($markerScan['status'] ?? '') !== 'success') {
            if ($failClosedOnMissingPdf) {
                $detail = trim((string) ($markerScan['message'] ?? 'berkas tidak dapat dibaca'));
                throw new \RuntimeException(
                    "Gagal memindai penanda tanda tangan pada berkas PDF aktif ({$detail}). Pastikan berkas PDF valid atau tolak pengajuan."
                );
            }
            return;
        }

        $visibleMarkers = $markerScan['markers'] ?? [];
        $hiddenMarkers = $markerScan['hidden_markers'] ?? [];
        $pendingCount = count($pendingBoundMarkers);

        if ($requireAllPdfMarkersBound && $pendingCount === 0 && count($approvedBoundMarkers) === 0) {
            throw new \RuntimeException('Alur tidak valid: Harus terdapat minimal 1 penandatangan sebelum meneruskan dokumen.');
        }
        if ($pendingCount > count($visibleMarkers)) {
            throw new \RuntimeException(
                "Alur tidak valid: jumlah langkah Tanda Tangan aktif ({$pendingCount}) melebihi slot penanda yang tersedia di berkas PDF aktif (" . count($visibleMarkers) . ').'
            );
        }
        foreach ($pendingBoundMarkers as $boundMarker) {
            if (!in_array($boundMarker, $visibleMarkers, true)) {
                if (in_array($boundMarker, $hiddenMarkers, true)) {
                    throw new \RuntimeException("Slot penanda {$boundMarker} sudah terpakai pada berkas PDF aktif.");
                }
                throw new \RuntimeException("Slot penanda {$boundMarker} tidak ditemukan pada berkas PDF aktif.");
            }
        }
        if ($requireAllPdfMarkersBound) {
            $orphanMarkers = array_values(array_diff($visibleMarkers, $pendingBoundMarkers));
            if ($orphanMarkers !== []) {
                $orphanList = implode(', ', $orphanMarkers);
                throw new \RuntimeException(
                    "Berkas PDF aktif masih menyisakan slot penanda yatim ({$orphanList}) yang belum terikat pada langkah Tanda Tangan mana pun. Unggah perbaikan berkas atau tolak pengajuan agar penanda mentah tidak tercetak pada surat final."
                );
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
        ?string $note = null,
        ?array $eligibilityCriteria = null
    ): bool {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }
            if ($doc['status'] !== 'checking_staff') {
                throw new \RuntimeException("Dokumen tidak dalam status checking_staff (status saat ini: {$doc['status']}).");
            }

            $isCustomized = (int) ($doc['is_route_customized'] ?? 0);

            // Rekam alur sebelum diteruskan untuk metadata audit
            $rawBefore = self::fetchFlowStepsForAudit($db, $documentId);
            $flowBefore = array_map(static function (array $s): array {
                return [
                    'name'   => $s['role_label'] ?? 'Pemeriksa',
                    'status' => 'normal',
                ];
            }, $rawBefore);

            // Kustomisasi tahapan oleh Staff TU jika diberikan (ADR 0003)
            if ($customizedSteps !== null && !empty($customizedSteps)) {
                $isCustomized = 1;
                $del = $db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id AND status IN ('pending', 'rejected') AND role_type != 'staff_tu'");
                $del->execute(['id' => $documentId]);

                $ins = $db->prepare("
                    INSERT INTO document_approval_steps (
                        document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at
                    ) VALUES (
                        :doc_id, :order, :approver_uid, :role_type, :role_label, :action_type, :signature_marker, 'pending', NOW()
                    )
                ");

                foreach ($customizedSteps as $st) {
                    $stAction = $st['action_type'] ?? 'verify';
                    $stMarker = ($stAction === 'sign' && !empty($st['signature_marker'])) ? (string) $st['signature_marker'] : null;
                    $ins->execute([
                        'doc_id'           => $documentId,
                        'order'            => (int) $st['step_order'],
                        'approver_uid'     => isset($st['approver_user_id']) ? (int) $st['approver_user_id'] : null,
                        'role_type'        => $st['role_type'] ?? 'verifikator',
                        'role_label'       => $st['role_label'] ?? 'Pemeriksa',
                        'action_type'      => $stAction,
                        'signature_marker' => $stMarker,
                    ]);
                }
            }

            self::resolvePendingApprovalUsers($db, $doc);

            // Validasi ketat sebelum meneruskan: personil lengkap, minimal 1 penandatangan, dan kecocokan 1-ke-1 penanda PDF (ADR-0016)
            $stmtSteps = $db->prepare("
                SELECT id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status
                FROM document_approval_steps
                WHERE document_id = :id AND step_order >= 1 AND role_type != 'staff_tu'
                ORDER BY step_order ASC
            ");
            $stmtSteps->execute(['id' => $documentId]);
            $approverSteps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (empty($approverSteps)) {
                throw new \RuntimeException('Tentukan minimal satu pejabat verifikator atau penandatangan melalui Ubah Alur sebelum meneruskan dokumen.');
            }

            $allSignMarkers = [];
            $approvedSignMarkers = [];
            $pendingSignMarkers = [];
            foreach ($approverSteps as $st) {
                $stLabel = trim((string) ($st['role_label'] ?? 'Pemeriksa'));
                $stOrder = (int) ($st['step_order'] ?? 0);
                if (empty($st['approver_user_id']) || (int) $st['approver_user_id'] <= 0) {
                    throw new \RuntimeException("Tahap {$stLabel} (langkah {$stOrder}) belum memiliki personil Dosen/Pejabat konkret. Pilih personil melalui Ubah Alur sebelum meneruskan dokumen.");
                }
                if (($st['action_type'] ?? '') === 'sign') {
                    $marker = \App\Models\DocumentType::assertValidSignatureMarker(
                        isset($st['signature_marker']) ? (string) $st['signature_marker'] : null,
                        "Tahap {$stLabel} (langkah {$stOrder}) belum memiliki slot penanda yang valid"
                    );
                    if (in_array($marker, $allSignMarkers, true)) {
                        throw new \RuntimeException("Slot penanda {$marker} tidak boleh digunakan oleh lebih dari satu langkah tanda tangan.");
                    }
                    $allSignMarkers[] = $marker;
                    if (($st['status'] ?? '') === 'approved') {
                        $approvedSignMarkers[] = $marker;
                    } else {
                        $pendingSignMarkers[] = $marker;
                    }
                }
            }

            self::validatePdfSignatureMarkers(
                (string) ($doc['file_path'] ?? ''),
                $pendingSignMarkers,
                $approvedSignMarkers,
                requireAllPdfMarkersBound: true,
                failClosedOnMissingPdf: true
            );

            // Cari langkah pertama untuk menentukan status (in_verification vs waiting_signature)
            $step1 = $approverSteps[0];

            $nextStatus = (($step1['action_type'] ?? '') === 'sign')
                ? 'waiting_signature'
                : 'in_verification';

            $upd = $db->prepare("
                UPDATE documents
                SET status = :status, current_step = 1, is_route_customized = :is_custom, rejection_reason = NULL, updated_at = NOW()
                WHERE id = :id
            ");
            $upd->execute([
                'status'    => $nextStatus,
                'is_custom' => $isCustomized,
                'id'        => $documentId,
            ]);

            // Notifikasi ke verifikator / penandatangan langkah 1
            $step1ApproverUid = ($step1 && !empty($step1['approver_user_id'])) ? (int) $step1['approver_user_id'] : 0;
            if ($step1ApproverUid > 0) {
                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Dokumen Masuk', 'Dokumen diteruskan oleh Staff TU ke antrean Anda', NOW())
                ");
                $stmtNotif->execute([
                    'uid'    => $step1ApproverUid,
                    'doc_id' => $documentId,
                ]);
            }

            // Notifikasi ke Subjek Pemohon bahwa pengajuan telah diteruskan oleh Staff TU
            $applicantUid = (int) ($doc['applicant_user_id'] ?? 0);
            if ($applicantUid > 0 && $applicantUid !== $staffUserId && $applicantUid !== $step1ApproverUid) {
                $docCode = (string) ($doc['submission_code'] ?? ('#' . $documentId));
                $stmtNotifApp = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Dokumen Diteruskan ke Pejabat', :msg, NOW())
                ");
                $stmtNotifApp->execute([
                    'uid'    => $applicantUid,
                    'doc_id' => $documentId,
                    'msg'    => "Pengajuan dokumen {$docCode} telah diperiksa Staff TU dan diteruskan ke tahap persetujuan pejabat.",
                ]);
            }

            // Catatan evaluasi pemeriksaan berkas awal dari Staff TU (opsional)
            $evalNote = ($note !== null && trim($note) !== '') ? trim($note) : null;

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
                    ON CONFLICT (document_id, step_order) DO UPDATE SET
                        status = 'approved',
                        decision_note = EXCLUDED.decision_note,
                        approver_user_id = EXCLUDED.approver_user_id,
                        action_at = NOW()
                ");
                $stmtInsTu->execute([
                    'doc_id' => $documentId,
                    'uid'    => $staffUserId,
                    'note'   => $evalNote,
                ]);
            }

            // Rekam alur sesudah diteruskan & penugasan approver untuk metadata audit
            $rawAfter = self::fetchFlowStepsForAudit($db, $documentId);
            $flowAfter = array_map(static function (array $s) use ($isCustomized): array {
                return [
                    'name'   => $s['role_label'] ?? 'Pemeriksa',
                    'status' => $isCustomized ? 'modified' : 'normal',
                ];
            }, $rawAfter);
            $changesPayload = [
                'flow_before' => $flowBefore,
                'flow_after'  => $flowAfter,
                'alasan'      => $evalNote,
                'subtab'      => 'per_dokumen',
                'assignments' => array_map(static function (array $s): array {
                    return [
                        'role_label'       => $s['role_label'] ?? 'Pemeriksa',
                        'action_type'      => $s['action_type'] ?? 'verify',
                        'approver_user_id' => !empty($s['approver_user_id']) ? (int) $s['approver_user_id'] : null,
                    ];
                }, $rawAfter),
            ];
            $normalizedCriteria = is_array($eligibilityCriteria) ? array_values(array_unique(array_filter(array_map('strval', $eligibilityCriteria)))) : [];
            if (!empty($normalizedCriteria)) {
                $changesPayload['eligibility_criteria'] = $normalizedCriteria;
            }
            $changesJson = json_encode($changesPayload, JSON_UNESCAPED_UNICODE);

            if (count($normalizedCriteria) >= 3) {
                $baseDesc = 'Staff TU meneruskan dokumen (Kriteria Kelayakan Berkas Awal 3/3 terpenuhi)';
                $auditDesc = $evalNote !== null ? "{$baseDesc}: {$evalNote}" : ($baseDesc . '.');
            } else {
                $auditDesc = $evalNote !== null ? "Staff TU meneruskan dokumen: {$evalNote}" : 'Staff TU meneruskan dokumen.';
            }

            // Audit Log
            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, changes_json, created_at)
                VALUES (:uid, :doc_id, 'FORWARD_DOCUMENT', :desc, :changes_json, NOW())
            ");
            $stmtAudit->execute([
                'uid'          => $staffUserId,
                'doc_id'       => $documentId,
                'desc'         => $auditDesc,
                'changes_json' => $changesJson,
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
     * Staff TU mengunggah versi perbaikan berkas internal (append-only ke document_versions)
     * selama dokumen masih aktif di tahap pemeriksaan awal (checking_staff) sebelum diteruskan (ADR-0020).
     */
    public static function uploadStaffRevision(
        int $documentId,
        int $staffUserId,
        string $filePath,
        int $fileSize,
        ?string $notes = null
    ): int {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }
            if (!in_array((string) $doc['status'], ['submitted', 'checking_staff'], true)) {
                throw new \RuntimeException("Dokumen tidak dalam tahap pemeriksaan Staff TU (status saat ini: {$doc['status']}).");
            }

            $cleanNotes = $notes !== null ? trim($notes) : '';
            $nextVersion = self::appendDocumentVersion(
                $db,
                $documentId,
                $staffUserId,
                $filePath,
                $fileSize,
                $cleanNotes !== '' ? $cleanNotes : 'Revisi dokumen oleh Staff TU'
            );

            $hasLetterNumberMarker = (int) ($doc['has_letter_number_marker'] ?? 0);
            $detectedNomorSurat = self::detectNomorSuratMarkerInPdf(self::resolveStoredFilePath($filePath));
            if ($detectedNomorSurat !== null) {
                $hasLetterNumberMarker = $detectedNomorSurat ? 1 : 0;
            }

            $updDoc = $db->prepare("
                UPDATE documents
                SET file_path = :path,
                    has_letter_number_marker = :has_letter_number_marker,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $updDoc->execute([
                'path'                     => $filePath,
                'has_letter_number_marker' => $hasLetterNumberMarker,
                'id'                       => $documentId,
            ]);

            $stmtAudit = $db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
                VALUES (:uid, :doc_id, 'STAFF_UPLOAD_REVISION', :desc, NOW())
            ");
            $stmtAudit->execute([
                'uid'    => $staffUserId,
                'doc_id' => $documentId,
                'desc'   => "Staff TU mengunggah versi revisi {$nextVersion}",
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return $nextVersion;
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
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }
            $docStatus = (string) ($doc['status'] ?? '');
            if (!in_array($docStatus, ['in_verification', 'waiting_signature'], true)) {
                throw new \RuntimeException("Dokumen berstatus '{$docStatus}' tidak dapat disetujui pada tahap verifikasi.");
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
            if (($step['status'] ?? '') !== 'pending') {
                throw new \RuntimeException("Langkah persetujuan urutan {$stepOrder} sudah diproses (status: {$step['status']}).");
            }
            if ((int) ($step['step_order'] ?? 0) !== (int) ($doc['current_step'] ?? 0)) {
                throw new \RuntimeException("Langkah persetujuan urutan {$stepOrder} tidak sesuai dengan langkah aktif dokumen ({$doc['current_step']}).");
            }
            if ((int) ($step['approver_user_id'] ?? 0) !== $approverUserId) {
                throw new \RuntimeException("Anda tidak berwenang menyetujui langkah persetujuan urutan {$stepOrder}.");
            }
            if (($step['action_type'] ?? '') !== 'verify') {
                throw new \RuntimeException("Langkah urutan {$stepOrder} bukan tahap verifikasi/ACC (tipe: {$step['action_type']}).");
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
                // Tidak boleh memfinalisasi dokumen ke 'signed' tanpa tahap tanda tangan digital
                throw new \RuntimeException('Dokumen tidak dapat difinalisasi ke status signed tanpa tahap tanda tangan digital.');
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
     * Penolakan mutlak dokumen oleh Staff TU / Verifikator / Penandatangan (terminal — ADR-0020).
     * Mengunci status dokumen menjadi `rejected`, menandai hanya langkah penolak sebagai `rejected`
     * (langkah tersisa tetap `pending` di DB agar Riwayat Dosen akurat), mengirim notifikasi ke
     * Subjek Pemohon sekaligus Pembuat Dokumen bila berbeda, serta mengembalikan Tiket Permintaan
     * Dosen tertaut (status `diproses`) menjadi `baru`.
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
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $stmt = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            $docStatus = (string) ($doc['status'] ?? '');
            if (in_array($docStatus, ['signed', 'withdrawn', 'rejected', 'draft'], true)) {
                throw new \RuntimeException("Dokumen berstatus '{$docStatus}' tidak dapat ditolak.");
            }

            if ($docStatus === 'checking_staff' && $stepOrder === null) {
                $stepOrder = 0;
            }

            if (in_array($docStatus, ['in_verification', 'waiting_signature'], true)) {
                $stmtRole = $db->prepare("SELECT role FROM users WHERE id = :uid LIMIT 1");
                $stmtRole->execute(['uid' => $actorUserId]);
                $actorRole = (string) ($stmtRole->fetchColumn() ?: '');
                if ($actorRole === 'staff_tu') {
                    throw new \RuntimeException("Dokumen yang sudah berada pada tahap persetujuan pejabat tidak dapat ditolak oleh Staff TU.");
                }

                if ($stepOrder === null || $stepOrder <= 0) {
                    throw new \RuntimeException("Langkah persetujuan aktif wajib disertakan saat menolak dokumen pada tahap pejabat.");
                }

                $stmtTargetStep = $db->prepare("
                    SELECT id, status, role_type
                    FROM document_approval_steps
                    WHERE document_id = :id AND step_order = :order
                    FOR UPDATE
                ");
                $stmtTargetStep->execute(['id' => $documentId, 'order' => $stepOrder]);
                $targetStep = $stmtTargetStep->fetch(PDO::FETCH_ASSOC);
                if (!$targetStep || ($targetStep['status'] ?? '') !== 'pending' || ($targetStep['role_type'] ?? '') === 'staff_tu') {
                    throw new \RuntimeException("Langkah persetujuan target sudah diproses atau tidak valid untuk penolakan.");
                }
            }

            if ($stepOrder !== null) {
                if ($stepOrder === 0) {
                    $updStep = $db->prepare("
                        UPDATE document_approval_steps
                        SET status = 'rejected',
                            approver_user_id = COALESCE(approver_user_id, :actor_uid),
                            rejection_reason = :reason,
                            action_at = NOW()
                        WHERE document_id = :id AND step_order = :order
                    ");
                    $updStep->execute([
                        'actor_uid' => $actorUserId,
                        'reason'    => $reason,
                        'id'        => $documentId,
                        'order'     => $stepOrder,
                    ]);
                } else {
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

            // Kembalikan Tiket Permintaan Dosen tertaut (status diproses) ke status baru agar tidak menggantung (ADR-0020)
            $notifiedTicketRequesters = self::resetLinkedLecturerRequests($db, $documentId, 'rejected', $reason);

            // Notifikasi ke Subjek Pemohon sekaligus Pembuat Dokumen bila berbeda (ADR-0020)
            $notifyRecipients = [];
            $applicantUid = (int) ($doc['applicant_user_id'] ?? 0);
            $creatorUid = (int) ($doc['created_by'] ?? 0);
            if ($applicantUid > 0) {
                $notifyRecipients[] = $applicantUid;
            } elseif ($creatorUid > 0) {
                $notifyRecipients[] = $creatorUid;
            }
            if ($creatorUid > 0 && $creatorUid !== $applicantUid && $creatorUid !== $actorUserId) {
                $notifyRecipients[] = $creatorUid;
            }
            $notifyRecipients = array_values(array_diff(
                array_unique($notifyRecipients),
                $notifiedTicketRequesters
            ));

            if ($notifyRecipients !== []) {
                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Pengajuan Dokumen Ditolak', :msg, NOW())
                ");
                foreach ($notifyRecipients as $recipientUid) {
                    $stmtNotif->execute([
                        'uid'    => $recipientUid,
                        'doc_id' => $documentId,
                        'msg'    => "Pengajuan dokumen ditolak secara permanen: {$reason}",
                    ]);
                }
            }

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
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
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
            $docStatus = (string) ($doc['status'] ?? '');
            if (!in_array($docStatus, ['waiting_signature', 'in_verification'], true)) {
                throw new \RuntimeException("Dokumen berstatus '{$docStatus}' tidak dapat ditandatangani.");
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
            if (($step['status'] ?? '') !== 'pending') {
                throw new \RuntimeException("Langkah tanda tangan urutan {$stepOrder} sudah diproses (status: {$step['status']}).");
            }
            if ((int) ($step['step_order'] ?? 0) !== (int) ($doc['current_step'] ?? 0)) {
                throw new \RuntimeException("Langkah tanda tangan urutan {$stepOrder} tidak sesuai dengan langkah aktif dokumen ({$doc['current_step']}).");
            }
            if ((int) ($step['approver_user_id'] ?? 0) !== $signerUserId) {
                throw new \RuntimeException("Anda tidak berwenang menandatangani langkah urutan {$stepOrder}.");
            }
            if (($step['action_type'] ?? '') !== 'sign') {
                throw new \RuntimeException("Langkah urutan {$stepOrder} bukan tahap tanda tangan (tipe: {$step['action_type']}).");
            }

            \App\Models\DocumentType::assertValidSignatureMarker(
                isset($step['signature_marker']) ? (string) $step['signature_marker'] : null,
                "Langkah tanda tangan urutan {$stepOrder} tidak memiliki slot penanda yang valid"
            );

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
                RETURNING id
            ");
            $stmtSig->execute([
                'doc_id'  => $documentId,
                'uid'     => $signerUserId,
                'step_id' => $step['id'],
                'hash'    => $signatureHash,
                'ip'      => $requestMeta['ip_address'] ?? '127.0.0.1',
                'ua'      => $requestMeta['user_agent'] ?? 'CLI/SIGNET',
            ]);
            $signatureId = (int) $stmtSig->fetchColumn();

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

                $workingFilePath = $doc['file_path'] ?? null;
                $sourcePdfPath = self::resolveStoredFilePath((string) ($doc['file_path'] ?? ''));
                if ($sourcePdfPath !== null) {
                    $stampedIntermediate = DocumentStampingService::stampIntermediateDocument(
                        $db,
                        $doc,
                        $step,
                        $signerUserId,
                        $sourcePdfPath
                    );

                    $db->prepare("UPDATE signatures SET signature_hash = :hash WHERE id = :sig_id")
                        ->execute([
                            'hash'   => $stampedIntermediate['sha256'],
                            'sig_id' => $signatureId,
                        ]);

                    $workingFilePath = $stampedIntermediate['file_path'];
                }

                $updDoc = $db->prepare("
                    UPDATE documents
                    SET status = :status, current_step = :next_step, file_path = COALESCE(CAST(:fpath AS TEXT), file_path), updated_at = NOW()
                    WHERE id = :id
                ");
                $updDoc->execute([
                    'status'    => $nextStatus,
                    'next_step' => (int) $nextStep['step_order'],
                    'fpath'     => $workingFilePath,
                    'id'        => $documentId,
                ]);

                // Notifikasi ke approver / penandatangan langkah berikutnya setelah tanda tangan tahap antara
                if (!empty($nextStep['approver_user_id'])) {
                    $isNextSign = (($nextStep['action_type'] ?? '') === 'sign');
                    $stmtNextNotif = $db->prepare("
                        INSERT INTO notifications (user_id, document_id, title, message, created_at)
                        VALUES (:uid, :doc_id, :title, :msg, NOW())
                    ");
                    $stmtNextNotif->execute([
                        'uid'    => (int) $nextStep['approver_user_id'],
                        'doc_id' => $documentId,
                        'title'  => $isNextSign ? 'Dokumen Perlu Ditandatangani' : 'Dokumen Perlu Tindakan',
                        'msg'    => $isNextSign
                            ? 'Dokumen telah ditandatangani tahap sebelumnya dan menunggu tanda tangan Anda.'
                            : 'Dokumen melangkah ke antrean verifikasi Anda.',
                    ]);
                }
            } else {
                $signedFilePath = $requestMeta['file_path'] ?? $doc['file_path'];
                $sourcePdfPath = self::resolveStoredFilePath((string) ($doc['file_path'] ?? ''));

                // TAHAPAN FINAL: Alokasi nomor surat jika jenis dokumen mewajibkannya (ADR 0004)
                // atau jika dokumen SYS-LAINNYA memuat penanda {{nomor_surat}} pada berkas PDF aktif (ADR-0021).
                if (self::shouldAllocateLetterNumberOnFinalization($doc, $sourcePdfPath)) {
                    $academicUnitId = self::resolveIssuingAcademicUnitId($db, $doc);
                    $allocatedLetterNumber = LetterNumberService::allocate(
                        $documentId,
                        $academicUnitId,
                        $signerUserId
                    );
                }

                if ($sourcePdfPath !== null) {
                    $stampedResult = DocumentStampingService::stampFinalDocument(
                        $db,
                        $doc,
                        $step,
                        $signerUserId,
                        $sourcePdfPath,
                        $allocatedLetterNumber
                    );

                    // Perbarui bukti hash tanda tangan dengan hash SHA-256 aktual berkas PDF final
                    $db->prepare("UPDATE signatures SET signature_hash = :hash WHERE id = :sig_id")
                        ->execute([
                            'hash'   => $stampedResult['sha256'],
                            'sig_id' => $signatureId,
                        ]);

                    // Catat versi berkas final baru (append-only) pada document_versions
                    $db->prepare("UPDATE document_versions SET is_final = 0 WHERE document_id = :id")
                        ->execute(['id' => $documentId]);

                    $stmtMaxVer = $db->prepare("SELECT COALESCE(MAX(version_number), 0) + 1 FROM document_versions WHERE document_id = :id");
                    $stmtMaxVer->execute(['id' => $documentId]);
                    $nextVerNum = (int) $stmtMaxVer->fetchColumn();

                    $db->prepare("
                        INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final)
                        VALUES (:doc_id, :ver, :fpath, :fsize, :uid, :notes, 1)
                    ")->execute([
                        'doc_id' => $documentId,
                        'ver'    => $nextVerNum,
                        'fpath'  => $stampedResult['file_path'],
                        'fsize'  => $stampedResult['file_size'],
                        'uid'    => $signerUserId,
                        'notes'  => 'Dokumen disahkan dengan tanda tangan digital resmi',
                    ]);

                    $signedFilePath = $stampedResult['file_path'];
                } else {
                    // Tandai versi berkas terkini sebagai final (is_final = 1) bila berkas fisik tidak tersedia (mis. uji alur non-PDF)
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
                }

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

                // Notifikasi terdeduplikasi ke Subjek Pemohon dan Staff TU pembuat dokumen bahwa surat selesai disahkan
                $applicantUid = (int) ($doc['applicant_user_id'] ?? 0);
                $creatorUid = (int) ($doc['created_by'] ?? 0);
                $finalRecipients = array_values(array_unique(array_filter(
                    [$applicantUid, $creatorUid],
                    static fn (int $uid): bool => $uid > 0
                )));

                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Dokumen Telah Ditandatangani', :msg, NOW())
                ");
                foreach ($finalRecipients as $recipientUid) {
                    $msg = ($recipientUid === $creatorUid && $creatorUid !== $applicantUid)
                        ? 'Surat yang Anda ajukan telah selesai disahkan dan siap diunduh.'
                        : 'Surat Anda telah selesai disahkan dan siap diunduh.';
                    $stmtNotif->execute([
                        'uid'    => $recipientUid,
                        'doc_id' => $documentId,
                        'msg'    => $msg,
                    ]);
                }

                // Sinkronisasi proaktif status Tiket Permintaan Dosen tertaut ke 'selesai' (ADR-0007)
                self::completeLinkedLecturerRequests($db, $documentId, $doc, $allocatedLetterNumber, $finalRecipients);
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
        $db->exec("SELECT set_config('signet.audit_logged', '1', true)");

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

            // Sinkronisasi proaktif status Tiket Permintaan Dosen tertaut bila ada (ADR-0007)
            self::completeLinkedLecturerRequests($db, $documentId, $doc, null, $userId);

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
     * Pembuat dokumen menarik kembali pengajuan sebelum ditandatangani/selesai.
     * Memeriksa keberadaan tanda tangan/persetujuan penandatangan di dalam kunci transaksi FOR UPDATE,
     * membatalkan seluruh tahapan persetujuan yang masih pending, mengirim notifikasi ke pejabat aktif,
     * serta mengembalikan status Tiket Permintaan Dosen terkait bila ada.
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
            $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $stmtDoc = $db->prepare("SELECT * FROM documents WHERE id = :id FOR UPDATE");
            $stmtDoc->execute(['id' => $documentId]);
            $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                throw new \InvalidArgumentException("Dokumen ID {$documentId} tidak ditemukan.");
            }

            if ((int) ($doc['created_by'] ?? 0) !== $creatorUserId) {
                throw new \RuntimeException("Hanya pembuat dokumen yang dapat menarik pengajuan ini.");
            }

            if (in_array((string) ($doc['status'] ?? ''), ['signed', 'rejected', 'withdrawn'], true)) {
                throw new \RuntimeException("Dokumen dalam status final ({$doc['status']}) tidak dapat ditarik kembali.");
            }

            // Kunci seluruh tahapan persetujuan dokumen untuk mencegah race condition dengan tanda tangan bersamaan
            $stmtSteps = $db->prepare("
                SELECT *
                FROM document_approval_steps
                WHERE document_id = :id
                ORDER BY step_order ASC
                FOR UPDATE
            ");
            $stmtSteps->execute(['id' => $documentId]);
            $lockedSteps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Periksa apakah sudah ada tanda tangan atau tahap penandatanganan yang disetujui di dalam kunci transaksi
            $stmtSigCount = $db->prepare("SELECT COUNT(*) FROM signatures WHERE document_id = :id");
            $stmtSigCount->execute(['id' => $documentId]);
            $hasSignatureRow = ((int) $stmtSigCount->fetchColumn()) > 0;

            $hasApprovedSignStep = false;
            foreach ($lockedSteps as $st) {
                if (($st['action_type'] ?? '') === 'sign' && ($st['status'] ?? '') === 'approved') {
                    $hasApprovedSignStep = true;
                    break;
                }
            }

            if ($hasSignatureRow || $hasApprovedSignStep) {
                throw new \RuntimeException("Dokumen sudah ditandatangani dan tidak dapat ditarik.");
            }

            // Tentukan penerima notifikasi aktif sebelum tahapan pending dibatalkan
            $notifyUserIds = [];
            $docStatus = (string) ($doc['status'] ?? '');
            if ($docStatus === 'checking_staff') {
                $applicantUnits = self::resolveApplicantAcademicUnits($db, $doc);
                $targetUnitId = (int) ($doc['applicant_academic_unit_id'] ?? ($applicantUnits['prodi_id'] ?: $applicantUnits['jurusan_id']));
                if ($targetUnitId > 0) {
                    $notifyUserIds = self::resolveStaffRecipientsFromDb($db, (int) $doc['document_type_id'], $targetUnitId);
                }
            } elseif (in_array($docStatus, ['in_verification', 'waiting_signature'], true)) {
                $currentStepOrder = (int) ($doc['current_step'] ?? 1);
                $activeStep = null;
                foreach ($lockedSteps as $st) {
                    if ((int) ($st['step_order'] ?? 0) === $currentStepOrder && ($st['status'] ?? '') === 'pending') {
                        $activeStep = $st;
                        break;
                    }
                }
                if ($activeStep === null) {
                    foreach ($lockedSteps as $st) {
                        if (($st['role_type'] ?? '') !== 'staff_tu' && ($st['status'] ?? '') === 'pending') {
                            $activeStep = $st;
                            break;
                        }
                    }
                }
                if ($activeStep !== null) {
                    $approverUid = !empty($activeStep['approver_user_id'])
                        ? (int) $activeStep['approver_user_id']
                        : (self::resolveApprovalStepUserId($db, $activeStep, self::resolveApplicantAcademicUnits($db, $doc), false) ?? 0);
                    if ($approverUid > 0) {
                        $notifyUserIds[] = $approverUid;
                    }
                }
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

            // Langkah persetujuan yang belum tercapai dibiarkan berstatus 'pending' (tidak diubah ke 'rejected')
            // agar /dosen/riwayat tidak mencatat penolakan palsu; status dokumen 'withdrawn' menghentikan alur.

            // Kirim notifikasi in-app ke pejabat aktif yang sedang memproses dokumen
            $uniqueRecipients = array_values(array_filter(
                array_unique(array_map('intval', $notifyUserIds)),
                static fn (int $uid): bool => $uid > 0 && $uid !== $creatorUserId
            ));
            if ($uniqueRecipients !== []) {
                $docTitle = (string) ($doc['title'] ?? 'Dokumen');
                $docCode = (string) ($doc['submission_code'] ?? ('#' . $documentId));
                $stmtNotif = $db->prepare("
                    INSERT INTO notifications (user_id, document_id, title, message, created_at)
                    VALUES (:uid, :doc_id, 'Pengajuan Dokumen Ditarik', :msg, NOW())
                ");
                foreach ($uniqueRecipients as $uid) {
                    $stmtNotif->execute([
                        'uid'    => $uid,
                        'doc_id' => $documentId,
                        'msg'    => "Pengajuan dokumen '{$docTitle}' ({$docCode}) telah ditarik oleh pembuat dokumen. Alasan: {$reason}",
                    ]);
                }
            }

            // Sinkronkan / kembalikan status Tiket Permintaan Dosen terkait yang sedang diproses agar tidak menggantung
            self::resetLinkedLecturerRequests($db, $documentId, 'withdrawn', $reason);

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

    public static function resolveStoredFilePath(string $storedPath): ?string {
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
     * Membuat hasil tanda tangan sementara untuk pratinjau tanpa mengubah status dokumen.
     */
    public static function createSignaturePreviewPdf(int $documentId, int $signerUserId): string {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException('Koneksi database tidak tersedia.');
        }

        $stmtDoc = $db->prepare("
            SELECT d.id, d.file_path, d.submission_code, d.current_step,
                   d.applicant_type, d.applicant_user_id, d.applicant_academic_unit_id, d.letter_number,
                   dt.requires_letter_number,
                   das.role_label,
                   das.signature_marker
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

        \App\Models\DocumentType::assertValidSignatureMarker(
            isset($doc['signature_marker']) ? (string) $doc['signature_marker'] : null,
            'Pratinjau tanda tangan ditolak'
        );

        $sourcePdfPath = self::resolveStoredFilePath((string) $doc['file_path']);
        if ($sourcePdfPath === null) {
            throw new \RuntimeException('Berkas PDF dokumen tidak ditemukan untuk pratinjau tanda tangan.');
        }

        $previewPath = tempnam(sys_get_temp_dir(), 'signet-sign-preview-');
        if ($previewPath === false) {
            throw new \RuntimeException('Berkas sementara pratinjau tidak dapat dibuat.');
        }

        try {
            DocumentStampingService::stampPreviewDocument(
                $db,
                $doc,
                $signerUserId,
                $sourcePdfPath,
                $previewPath
            );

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
     * Memindai keberadaan penanda {{nomor_surat}} pada berkas PDF di disk.
     * Mengembalikan null jika berkas tidak tersedia atau pemindaian gagal.
     */
    private static function detectNomorSuratMarkerInPdf(?string $absPdfPath): ?bool {
        if ($absPdfPath === null || !is_file($absPdfPath)) {
            return null;
        }
        $scan = \App\Helpers\PdfSigner::scanMarkers($absPdfPath, ['{{nomor_surat}}']);
        if (($scan['status'] ?? '') !== 'success') {
            return null;
        }
        return !empty($scan['has_nomor_surat']);
    }

    /**
     * Menentukan apakah dokumen wajib memperoleh alokasi Nomor Surat Resmi saat finalisasi.
     * Jenis dokumen reguler mengikuti flag requires_letter_number, sedangkan SYS-LAINNYA
     * bersifat kondisional berdasarkan keberadaan {{nomor_surat}} pada berkas PDF aktif.
     */
    private static function shouldAllocateLetterNumberOnFinalization(array $doc, ?string $sourcePdfPath): bool {
        if ((int) ($doc['requires_letter_number'] ?? 0) === 1) {
            return true;
        }

        if (($doc['type_code'] ?? '') !== \App\Models\DocumentType::CODE_LAINNYA) {
            return false;
        }

        $detected = self::detectNomorSuratMarkerInPdf($sourcePdfPath);
        if ($detected !== null) {
            return $detected;
        }

        return (int) ($doc['has_letter_number_marker'] ?? 0) === 1;
    }

    /**
     * Memastikan Unit Akademik penerbit nomor surat tersedia dari dokumen atau profil pemohon.
     * Menolak tanpa fallback statis bila tidak ditemukan.
     */
    private static function resolveIssuingAcademicUnitId(PDO $db, array $doc): int {
        $unitId = (int) ($doc['applicant_academic_unit_id'] ?? 0);
        if ($unitId > 0) {
            return $unitId;
        }

        $applicantUserId = (int) ($doc['applicant_user_id'] ?? 0);
        $createdBy = (int) ($doc['created_by'] ?? 0);
        if ($applicantUserId > 0 || $createdBy > 0) {
            $units = self::resolveApplicantAcademicUnits($db, [
                'applicant_type'    => (string) ($doc['applicant_type'] ?? ''),
                'applicant_user_id' => $applicantUserId,
                'created_by'        => $createdBy,
            ]);
            $resolvedUnitId = (int) (($units['prodi_id'] ?? 0) ?: ($units['jurusan_id'] ?? 0));
            if ($resolvedUnitId > 0) {
                return $resolvedUnitId;
            }
        }

        throw new \RuntimeException('Unit akademik penerbit nomor surat tidak ditemukan pada dokumen atau profil pemohon.');
    }

    /**
     * Menambahkan baris baru ke tabel document_versions secara append-only dan mengembalikan nomor versi baru.
     */
    private static function appendDocumentVersion(
        PDO $db,
        int $documentId,
        int $uploaderUserId,
        string $filePath,
        int $fileSize,
        string $changeNotes
    ): int {
        $stmtVer = $db->prepare("
            SELECT COALESCE(MAX(version_number), 0) + 1
            FROM document_versions
            WHERE document_id = :id
        ");
        $stmtVer->execute(['id' => $documentId]);
        $nextVersion = (int) $stmtVer->fetchColumn();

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
            'uploader' => $uploaderUserId,
            'notes'    => "{$changeNotes} (v{$nextVersion})",
        ]);

        return $nextVersion;
    }

    /**
     * Memperbarui secara proaktif seluruh Tiket Permintaan Dosen yang tertaut ke dokumen resmi
     * menjadi status 'selesai' (is_sent_without_official = 0) saat dokumen disahkan ('signed') sesuai ADR-0007.
     *
     * @param array<string, mixed> $doc
     */
    private static function completeLinkedLecturerRequests(
        PDO $db,
        int $documentId,
        array $doc,
        ?string $letterNumber = null,
        int|array|null $alreadyNotifiedUserIds = null
    ): void {
        $notifiedList = is_array($alreadyNotifiedUserIds)
            ? array_map('intval', $alreadyNotifiedUserIds)
            : ($alreadyNotifiedUserIds !== null ? [(int) $alreadyNotifiedUserIds] : []);
        $stmtTickets = $db->prepare("
            SELECT id, request_code, title, requester_id, status
            FROM permintaan_dosen
            WHERE related_document_id = :doc_id
            FOR UPDATE
        ");
        $stmtTickets->execute(['doc_id' => $documentId]);
        $tickets = $stmtTickets->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($tickets === []) {
            return;
        }

        $finalStatusesSql = \App\Models\PermintaanDosen::finalStatusesSql();
        $stmtUpdate = $db->prepare("
            UPDATE permintaan_dosen
            SET status = 'selesai',
                is_sent_without_official = 0,
                sent_at = COALESCE(sent_at, NOW()),
                updated_at = NOW()
            WHERE id = :ticket_id
              AND status NOT IN ({$finalStatusesSql})
        ");

        $docTitle = (string) ($doc['title'] ?? 'Dokumen Resmi');
        $numberLabel = ($letterNumber !== null && trim($letterNumber) !== '')
            ? ' (Nomor: ' . trim($letterNumber) . ')'
            : '';

        $stmtNotif = $db->prepare("
            INSERT INTO notifications (user_id, document_id, title, message, created_at)
            VALUES (:uid, :doc_id, 'Tiket Permintaan Dosen Selesai', :msg, NOW())
        ");

        foreach ($tickets as $ticket) {
            if (\App\Models\PermintaanDosen::isFinalStatus((string) ($ticket['status'] ?? ''))) {
                continue;
            }
            $stmtUpdate->execute(['ticket_id' => (int) $ticket['id']]);
            if ($stmtUpdate->rowCount() > 0) {
                $requesterId = (int) ($ticket['requester_id'] ?? 0);
                if ($requesterId > 0 && !in_array($requesterId, $notifiedList, true)) {
                    $stmtNotif->execute([
                        'uid'    => $requesterId,
                        'doc_id' => $documentId,
                        'msg'    => "Tiket Permintaan Dosen {$ticket['request_code']} ('{$docTitle}') telah selesai disahkan{$numberLabel} dan siap diunduh.",
                    ]);
                }
            }
        }
    }

    /**
     * Kembalikan Tiket Permintaan Dosen tertaut (status diproses) ke status baru,
     * lepas relasi dokumen serta staf penangan, dan kirim notifikasi konteks tiket ke Dosen pemohon
     * saat dokumen ditolak permanen atau ditarik (ADR-0007, ADR-0020).
     *
     * @return int[] Daftar user_id Dosen pemohon yang sudah dikirimi notifikasi tiket
     */
    private static function resetLinkedLecturerRequests(
        PDO $db,
        int $documentId,
        string $eventType = 'rejected',
        string $reason = ''
    ): array {
        $stmtTickets = $db->prepare("
            SELECT id, request_code, title, requester_id, status
            FROM permintaan_dosen
            WHERE related_document_id = :doc_id
            FOR UPDATE
        ");
        $stmtTickets->execute(['doc_id' => $documentId]);
        $linkedTickets = $stmtTickets->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($linkedTickets === []) {
            return [];
        }

        $stmtResetTicket = $db->prepare("
            UPDATE permintaan_dosen
            SET status = 'baru',
                related_document_id = NULL,
                assigned_staff_id = NULL,
                updated_at = NOW()
            WHERE id = :ticket_id
        ");
        $stmtNotifyRequester = $db->prepare("
            INSERT INTO notifications (user_id, document_id, title, message, created_at)
            VALUES (:uid, :doc_id, :title, :msg, NOW())
        ");

        $isWithdrawn = ($eventType === 'withdrawn');
        $cleanReason = trim($reason);
        $notifiedRequesterIds = [];

        foreach ($linkedTickets as $ticket) {
            if (($ticket['status'] ?? '') !== 'diproses') {
                continue;
            }
            $stmtResetTicket->execute(['ticket_id' => (int) $ticket['id']]);

            $requesterId = (int) ($ticket['requester_id'] ?? 0);
            if ($requesterId > 0) {
                $ticketCode = trim((string) ($ticket['request_code'] ?? ('#' . (int) $ticket['id'])));
                $ticketTitle = trim((string) ($ticket['title'] ?? 'Tiket Permintaan Dosen'));
                $reasonSuffix = $cleanReason !== '' ? " Alasan: {$cleanReason}." : '';

                if ($isWithdrawn) {
                    $notifTitle = 'Pengajuan Dokumen Tiket Ditarik';
                    $notifMsg = "Dokumen resmi untuk Tiket Permintaan Dosen {$ticketCode} ('{$ticketTitle}') ditarik oleh Staff TU.{$reasonSuffix} Staff TU akan menindaklanjuti ulang tiket Anda.";
                } else {
                    $notifTitle = 'Pengajuan Dokumen Tiket Ditolak';
                    $notifMsg = "Dokumen resmi untuk Tiket Permintaan Dosen {$ticketCode} ('{$ticketTitle}') ditolak oleh pejabat.{$reasonSuffix} Staff TU akan menindaklanjuti ulang tiket Anda.";
                }

                $stmtNotifyRequester->execute([
                    'uid'    => $requesterId,
                    'doc_id' => $documentId,
                    'title'  => $notifTitle,
                    'msg'    => $notifMsg,
                ]);
                $notifiedRequesterIds[] = $requesterId;
            }
        }

        return array_values(array_unique($notifiedRequesterIds));
    }

    /**
     * Mengambil daftar tahapan persetujuan dokumen untuk kebutuhan pencatatan metadata audit.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function fetchFlowStepsForAudit(PDO $db, int $documentId): array {
        $stmt = $db->prepare("
            SELECT role_label, action_type, approver_user_id
            FROM document_approval_steps
            WHERE document_id = :id AND step_order > 0
            ORDER BY step_order ASC
        ");
        $stmt->execute(['id' => $documentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
