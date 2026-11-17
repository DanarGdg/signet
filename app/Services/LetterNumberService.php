<?php
declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

class LetterNumberService {
    /**
     * Format nomor surat resmi standar institusi:
     * PNJ/{UNIT_CODE}/{YEAR}/{4_DIGIT_SEQUENCE}
     * Contoh: PNJ/TI/2026/0142
     */
    public static function format(string $unitCode, int $year, int $sequence): string {
        $seqFormatted = str_pad((string)$sequence, 4, '0', STR_PAD_LEFT);
        return "PNJ/{$unitCode}/{$year}/{$seqFormatted}";
    }

    /**
     * Alokasikan nomor surat resmi secara atomik (bebas race condition).
     * Format: PNJ/{UNIT_CODE}/{YEAR}/{4_DIGIT_SEQUENCE}
     * Contoh: PNJ/TI/2026/0142
     *
     * @param int $documentId ID Dokumen transaksi
     * @param int $academicUnitId ID Unit akademik penerbit nomor
     * @param int $allocatedBy ID Pengguna penandatangan yang mengalokasikan (users.id)
     * @param int|null $year Tahun kalender (opsional, default tahun berjalan)
     * @return string Nomor surat yang dialokasikan
     */
    public static function allocate(
        int $documentId,
        int $academicUnitId,
        int $allocatedBy,
        ?int $year = null
    ): string {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $year = $year ?? (int) date('Y');

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            // 1. Ambil kode unit akademik (misal TI, TRPL, GEO, JTIK)
            $stmtUnit = $db->prepare("SELECT code FROM academic_units WHERE id = :id LIMIT 1");
            $stmtUnit->execute(['id' => $academicUnitId]);
            $unitCode = (string) ($stmtUnit->fetchColumn() ?: 'TI');

            // 2. Lock & hitung sequence tertinggi untuk unit dan tahun tersebut (SELECT ... FOR UPDATE)
            $stmtSeq = $db->prepare("
                SELECT COALESCE(MAX(sequence_number), 0) + 1 AS next_seq
                FROM letter_numbers
                WHERE academic_unit_id = :unit_id AND year = :year
                FOR UPDATE
            ");
            $stmtSeq->execute(['unit_id' => $academicUnitId, 'year' => $year]);
            $nextSeq = (int) $stmtSeq->fetchColumn();

            // 3. Susun format nomor surat
            $fullNumber = self::format($unitCode, $year, $nextSeq);

            // 4. Masukkan ke tabel letter_numbers skema v2 (kolom: letter_number)
            $stmtIns = $db->prepare("
                INSERT INTO letter_numbers
                    (document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at)
                VALUES
                    (:doc_id, :unit_id, :let_num, :seq, :year, :alloc_by, NOW())
            ");
            $stmtIns->execute([
                'doc_id'   => $documentId,
                'unit_id'  => $academicUnitId,
                'let_num'  => $fullNumber,
                'seq'      => $nextSeq,
                'year'     => $year,
                'alloc_by' => $allocatedBy,
            ]);

            // 5. Update kolom letter_number pada tabel documents
            $stmtDoc = $db->prepare("
                UPDATE documents
                SET letter_number = :let_num, updated_at = NOW()
                WHERE id = :id
            ");
            $stmtDoc->execute([
                'let_num' => $fullNumber,
                'id'      => $documentId,
            ]);

            if (!$isNested) {
                $db->commit();
            }

            return $fullNumber;
        } catch (\Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
