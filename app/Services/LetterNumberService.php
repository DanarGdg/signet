<?php
declare(strict_types=1);

namespace App\Services;

use Core\Database;

class LetterNumberService {
    /**
     * Alokasikan nomor surat resmi secara atomik (bebas race condition).
     * Format: PNJ/{PRODI_CODE}/{YEAR}/{4_DIGIT_SEQUENCE}
     * Contoh: PNJ/TI/2026/0142
     */
    public static function allocate(
        int $documentId,
        int $academicUnitId,
        int $allocatedBy
    ): string {
        $db = Database::getInstance()->getConnection();
        $year = (int) date('Y');

        $db->beginTransaction();
        try {
            // 1. Ambil kode unit akademik (misal TI, TRPL, GEO)
            $stmtUnit = $db->prepare("SELECT code FROM academic_units WHERE id = :id LIMIT 1");
            $stmtUnit->execute(['id' => $academicUnitId]);
            $unitCode = (string) ($stmtUnit->fetchColumn() ?: 'TI');

            // 2. Lock & hitung sequence tertinggi untuk unit dan tahun tersebut
            $stmtSeq = $db->prepare("
                SELECT COALESCE(MAX(sequence_number), 0) + 1 AS next_seq
                FROM letter_numbers
                WHERE academic_unit_id = :unit_id AND year = :year
                FOR UPDATE
            ");
            $stmtSeq->execute(['unit_id' => $academicUnitId, 'year' => $year]);
            $nextSeq = (int) $stmtSeq->fetchColumn();

            // 3. Susun format nomor surat
            $seqFormatted = str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
            $fullNumber = "PNJ/{$unitCode}/{$year}/{$seqFormatted}";

            // 4. Masukkan ke tabel letter_numbers
            $stmtIns = $db->prepare("
                INSERT INTO letter_numbers
                    (document_id, academic_unit_id, number_format, sequence_number, year, allocated_by, allocated_at)
                VALUES
                    (:doc_id, :unit_id, :num_fmt, :seq, :year, :alloc_by, NOW())
            ");
            $stmtIns->execute([
                'doc_id'   => $documentId,
                'unit_id'  => $academicUnitId,
                'num_fmt'  => $fullNumber,
                'seq'      => $nextSeq,
                'year'     => $year,
                'alloc_by' => $allocatedBy,
            ]);

            // 5. Update kolom letter_number pada tabel documents
            $stmtDoc = $db->prepare("
                UPDATE documents
                SET letter_number = :let_num, status = 'signed', updated_at = NOW()
                WHERE id = :id
            ");
            $stmtDoc->execute([
                'let_num' => $fullNumber,
                'id'      => $documentId,
            ]);

            $db->commit();
            return $fullNumber;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
