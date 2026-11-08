<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Document extends Model {
    protected string $table = 'documents';

    /**
     * Mengambil daftar dokumen terbaru yang diajukan oleh pengguna tertentu.
     */
    public function getRecentByUser(int $userId, int $limit = 5): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   staff.name AS assigned_staff_name,
                   signer.name AS target_signer_name
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            WHERE d.submitted_by = :user_id
            ORDER BY d.created_at DESC
            LIMIT :limit
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Mencari dokumen lengkap untuk verifikasi keabsahan berdasarkan kode registrasi / nomor surat / nama file.
     */
    public function findForVerification(string $code): ?array {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            return null;
        }

        // Variasi kode untuk pencarian fleksibel (misal PNJ-TI-2026-0117-4M8Q -> PNJ/TI/2026/0117)
        $codeNoSuffix = preg_replace('/-[A-Z0-9]{4}$/i', '', $cleanCode);
        $slashCode = str_replace('-', '/', $cleanCode);
        $slashNoSuffix = str_replace('-', '/', $codeNoSuffix);
        $hyphenCode = str_replace('/', '-', $cleanCode);

        $sql = "
            SELECT d.*,
                   dt.name AS document_type_name,
                   dt.category AS document_type_category,
                   sub.name AS submitter_name,
                   sub.nim_nip AS submitter_nim,
                   sub.email AS submitter_email,
                   sub_unit.name AS submitter_unit,
                   signer.name AS signer_name,
                   signer.nim_nip AS signer_nip,
                   signer.role AS signer_role,
                   signer.signature_image AS signer_signature,
                   signer_unit.name AS signer_unit,
                   staff.name AS staff_name
            FROM {$this->table} d
            LEFT JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users sub ON d.submitted_by = sub.id
            LEFT JOIN academic_units sub_unit ON sub.academic_unit_id = sub_unit.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            LEFT JOIN academic_units signer_unit ON signer.academic_unit_id = signer_unit.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            WHERE d.submission_code IN (:c1, :c2, :c3, :c4, :c5)
               OR d.letter_number IN (:c6, :c7, :c8, :c9, :c10)
               OR d.title LIKE :code_like
            ORDER BY d.id DESC
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'c1' => $cleanCode,
            'c2' => $codeNoSuffix,
            'c3' => $slashCode,
            'c4' => $slashNoSuffix,
            'c5' => $hyphenCode,
            'c6' => $cleanCode,
            'c7' => $codeNoSuffix,
            'c8' => $slashCode,
            'c9' => $slashNoSuffix,
            'c10' => $hyphenCode,
            'code_like' => '%' . $cleanCode . '%'
        ]);

        $doc = $stmt->fetch();
        return $doc ?: null;
    }

    /**
     * Mengambil riwayat verifikasi berjenjang untuk dokumen tertentu.
     */
    public function getVerificationSteps(int $documentId): array {
        $sql = "
            SELECT vs.*,
                   u.name AS verifier_name,
                   u.role AS verifier_role,
                   u.nim_nip AS verifier_nip,
                   au.name AS verifier_unit
            FROM verification_steps vs
            JOIN users u ON vs.verifier_id = u.id
            LEFT JOIN academic_units au ON u.academic_unit_id = au.id
            WHERE vs.document_id = :doc_id
            ORDER BY vs.step_order ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil riwayat tanda tangan digital untuk dokumen tertentu.
     */
    public function getSignatures(int $documentId): array {
        $sql = "
            SELECT s.*,
                   u.name AS signer_name,
                   u.role AS signer_role,
                   u.nim_nip AS signer_nip,
                   u.signature_image,
                   au.name AS signer_unit
            FROM signatures s
            JOIN users u ON s.signer_id = u.id
            LEFT JOIN academic_units au ON u.academic_unit_id = au.id
            WHERE s.document_id = :doc_id
            ORDER BY s.signed_at ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll();
    }
}
