<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class DosenDashboard extends Model {
    /** @return array{stats: array<string, int>, documents: array<int, array<string, mixed>>, older_count: int} */
    public function overviewForUser(int $userId): array {
        $stats = [
            'signature' => $this->count(
                "SELECT COUNT(*) FROM documents WHERE target_signer_id = ? AND status = 'waiting_signature'",
                [$userId]
            ),
            'approval' => $this->count(
                "SELECT COUNT(DISTINCT d.id)
                   FROM documents d
                   JOIN verification_steps vs ON vs.document_id = d.id
                  WHERE vs.verifier_id = ? AND vs.status = 'pending' AND d.status = 'in_verification'",
                [$userId]
            ),
            'students' => $this->count(
                "SELECT COUNT(*)
                   FROM documents d
                   JOIN users u ON u.id = d.submitted_by
                  WHERE d.target_signer_id = ? AND d.route_type = 'langsung_dosen'
                    AND u.role = 'mahasiswa' AND d.status IN ('waiting_signature', 'in_verification')",
                [$userId]
            ),
            'completed' => $this->count(
                "SELECT COUNT(*) FROM signatures
                  WHERE signer_id = ? AND signed_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
                    AND signed_at < DATE_ADD(DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'), INTERVAL 1 MONTH)",
                [$userId]
            ),
        ];

        $sql = "
            SELECT d.id, d.submission_code, d.title, u.name AS applicant,
                   'Dosen' AS role_label, 'Tanda tangan' AS action_label,
                   d.created_at, TIMESTAMPDIFF(DAY, d.created_at, NOW()) AS waiting_days
              FROM documents d
              JOIN users u ON u.id = d.submitted_by
             WHERE d.target_signer_id = ? AND d.status = 'waiting_signature'
            UNION ALL
            SELECT d.id, d.submission_code, d.title, u.name AS applicant,
                   'Dosen' AS role_label, 'ACC' AS action_label,
                   d.created_at, TIMESTAMPDIFF(DAY, d.created_at, NOW()) AS waiting_days
              FROM documents d
              JOIN users u ON u.id = d.submitted_by
              JOIN verification_steps vs ON vs.document_id = d.id
             WHERE vs.verifier_id = ? AND vs.status = 'pending' AND d.status = 'in_verification'
             ORDER BY created_at ASC
             LIMIT 5";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $userId]);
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
                 WHERE d.target_signer_id = ? AND d.status = 'waiting_signature'
                   AND d.created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)
                UNION
                SELECT d.id
                  FROM documents d
                  JOIN verification_steps vs ON vs.document_id = d.id
                 WHERE vs.verifier_id = ? AND vs.status = 'pending' AND d.status = 'in_verification'
                   AND d.created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)
            ) AS waiting_documents",
            [$userId, $userId]
        );

        return ['stats' => $stats, 'documents' => $documents, 'older_count' => $olderCount];
    }

    private function count(string $sql, array $params): int {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
