<?php
declare(strict_types=1);

namespace Tests\Support;

use PDO;
use Throwable;

/**
 * Helper pembersihan data uji PostgreSQL yang selaras dengan ADR-0012:
 * seluruh bypass trigger (signet.allow_maintenance & signet.audit_logged)
 * selalu dijalankan secara transaction-local (is_local = true) di dalam transaksi.
 */
final class TestDbCleanup {
    /**
     * Menjalankan aksi pembersihan di dalam blok transaksi dengan pengaturan
     * signet.allow_maintenance (dan opsional signet.audit_logged) bersifat transaction-local.
     */
    public static function runInMaintenance(PDO $db, callable $callback, bool $suppressAuditTrigger = true): void {
        $startedTx = !$db->inTransaction();
        if ($startedTx) {
            $db->beginTransaction();
        }

        try {
            $db->exec("SELECT set_config('signet.allow_maintenance', 'on', true)");
            if ($suppressAuditTrigger) {
                $db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            }

            $callback($db);

            if ($startedTx) {
                $db->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menghapus dokumen uji beserta seluruh relasinya (notifications, audit_logs,
     * signatures, letter_numbers, document_versions, document_approval_steps)
     * tanpa memicu baris fallback DB_DELETE_DOCUMENT.
     *
     * @param int[] $docIds
     */
    public static function deleteDocuments(PDO $db, array $docIds, bool $unlinkPermintaan = false): void {
        $ids = array_values(array_unique(array_filter(array_map('intval', $docIds), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        self::runInMaintenance($db, static function (PDO $pdo) use ($ids, $placeholders, $unlinkPermintaan): void {
            if ($unlinkPermintaan) {
                $pdo->prepare("UPDATE permintaan_dosen SET related_document_id = NULL WHERE related_document_id IN ({$placeholders})")->execute($ids);
            }
            $pdo->prepare("DELETE FROM notifications WHERE document_id IN ({$placeholders})")->execute($ids);
            $pdo->prepare("DELETE FROM audit_logs WHERE document_id IN ({$placeholders})")->execute($ids);
            $pdo->prepare("DELETE FROM signatures WHERE document_id IN ({$placeholders})")->execute($ids);
            $pdo->prepare("DELETE FROM letter_numbers WHERE document_id IN ({$placeholders})")->execute($ids);
            $pdo->prepare("DELETE FROM document_versions WHERE document_id IN ({$placeholders})")->execute($ids);
            $pdo->prepare("DELETE FROM document_approval_steps WHERE document_id IN ({$placeholders})")->execute($ids);
            $pdo->prepare("DELETE FROM documents WHERE id IN ({$placeholders})")->execute($ids);
        });
    }

    /**
     * Menghapus baris audit_logs yang tercipta setelah ambang ID tertentu (termasuk jika tabel awalnya kosong: 0).
     */
    public static function deleteAuditLogsAfter(PDO $db, int $maxAuditId): void {
        self::runInMaintenance($db, static function (PDO $pdo) use ($maxAuditId): void {
            $pdo->prepare('DELETE FROM audit_logs WHERE id > ?')->execute([$maxAuditId]);
        }, false);
    }

    /**
     * Membuat dokumen uji sementara berstatus in_verification dengan 3 tahap alur:
     * Kaprodi -> Dosen -> Kajur (untuk pengujian tampilan alur antrean dinamis).
     */
    public static function createQueueDocWithDosen(PDO $db, string $codePrefix = 'T-SQ'): int {
        $code = $codePrefix . '-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtDoc = $db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, 'Uji Alur Dinamis Dosen', 'Perihal Uji', 2, 1,
                'mahasiswa', 1, 2,
                'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NOW(), NOW()
            )
            RETURNING id
        ");
        $stmtDoc->execute(['code' => $code]);
        $docId = (int) $stmtDoc->fetchColumn();

        $insStep = $db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at, updated_at
            ) VALUES (:doc_id, :ord, :uid, :rtype, :rlabel, :act, :marker, :st, NOW(), NOW())
        ");
        $insStep->execute(['doc_id' => $docId, 'ord' => 1, 'uid' => 3, 'rtype' => 'verifikator', 'rlabel' => 'Kaprodi', 'act' => 'verify', 'marker' => null, 'st' => 'pending']);
        $insStep->execute(['doc_id' => $docId, 'ord' => 2, 'uid' => 5, 'rtype' => 'verifikator', 'rlabel' => 'Dosen', 'act' => 'verify', 'marker' => null, 'st' => 'pending']);
        $insStep->execute(['doc_id' => $docId, 'ord' => 3, 'uid' => 4, 'rtype' => 'penandatangan', 'rlabel' => 'Kajur', 'act' => 'sign', 'marker' => '{{ttd_1}}', 'st' => 'pending']);
        return $docId;
    }
}
