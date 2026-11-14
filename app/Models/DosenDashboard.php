<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

/**
 * DosenDashboard - statistik & daftar dokumen untuk Beranda dosen.
 *
 * Skema: database/schema.sql + database/seeds.sql
 *   documents.signer_id            -> lecturers.id
 *   verification_steps.verifier_id -> lecturers.id
 *   signatures.user_id             -> users.id
 *   documents.student_id           -> students.id (NULL untuk atas nama dosen/internal)
 */
class DosenDashboard extends Model {
    /** @return array{stats: array<string, int>, documents: array<int, array<string, mixed>>, older_count: int} */
    public function overviewForUser(int $userId): array {
        $lecturerId = $this->lecturerId($userId);

        $stats = [
            'signature' => $this->count(
                "SELECT COUNT(*) FROM documents
                  WHERE signer_id = ? AND status = 'waiting_signature'",
                [$lecturerId]
            ),
            'approval' => $this->count(
                "SELECT COUNT(DISTINCT d.id)
                   FROM documents d
                   JOIN verification_steps vs ON vs.document_id = d.id
                  WHERE vs.verifier_id = ? AND vs.status = 'pending' AND d.status = 'in_verification'",
                [$lecturerId]
            ),
            'students' => $this->count(
                "SELECT COUNT(*)
                   FROM documents d
                  WHERE d.signer_id = ? AND d.route_type = 'langsung_dosen'
                    AND d.student_id IS NOT NULL
                    AND d.status IN ('waiting_signature', 'in_verification')",
                [$lecturerId]
            ),
            'completed' => $this->count(
                "SELECT COUNT(*) FROM signatures
                  WHERE user_id = ? AND signed_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
                    AND signed_at < DATE_ADD(DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'), INTERVAL 1 MONTH)",
                [$userId]
            ),
        ];

        $sql = "
            SELECT d.id, d.submission_code, d.title,
                   COALESCE(s.name, ol.name, 'Internal Jurusan') AS applicant,
                   'Dosen' AS role_label, 'Tanda tangan' AS action_label,
                   d.created_at, TIMESTAMPDIFF(DAY, d.created_at, NOW()) AS waiting_days
              FROM documents d
              LEFT JOIN students s ON d.student_id = s.id
              LEFT JOIN lecturers ol ON d.on_behalf_lecturer_id = ol.id
             WHERE d.signer_id = ? AND d.status = 'waiting_signature'
            UNION ALL
            SELECT d.id, d.submission_code, d.title,
                   COALESCE(s.name, ol.name, 'Internal Jurusan') AS applicant,
                   vs.role_label, 'ACC' AS action_label,
                   d.created_at, TIMESTAMPDIFF(DAY, d.created_at, NOW()) AS waiting_days
              FROM documents d
              LEFT JOIN students s ON d.student_id = s.id
              LEFT JOIN lecturers ol ON d.on_behalf_lecturer_id = ol.id
              JOIN verification_steps vs ON vs.document_id = d.id
             WHERE vs.verifier_id = ? AND vs.status = 'pending' AND d.status = 'in_verification'
             ORDER BY created_at ASC
             LIMIT 5";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$lecturerId, $lecturerId]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($documents as &$document) {
            $document['id'] = (int) $document['id'];
            $document['waiting_days'] = (int) $document['waiting_days'];
            $document['action_url'] = '/dosen/perlu-tindakan/dokumen/' . $document['id'];
        }
        unset($document);

        $olderCount = $this->count(
            "SELECT COUNT(*) FROM (
                SELECT d.id
                  FROM documents d
                 WHERE d.signer_id = ? AND d.status = 'waiting_signature'
                   AND d.created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)
                UNION
                SELECT d.id
                  FROM documents d
                  JOIN verification_steps vs ON vs.document_id = d.id
                 WHERE vs.verifier_id = ? AND vs.status = 'pending' AND d.status = 'in_verification'
                   AND d.created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)
            ) AS waiting_documents",
            [$lecturerId, $lecturerId]
        );

        return ['stats' => $stats, 'documents' => $documents, 'older_count' => $olderCount];
    }

    /** lecturers.id untuk user yang login (0 bila bukan dosen terdaftar). */
    private function lecturerId(int $userId): int {
        $stmt = $this->db->prepare("SELECT id FROM lecturers WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    private function count(string $sql, array $params): int {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
