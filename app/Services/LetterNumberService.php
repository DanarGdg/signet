<?php
declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

class LetterNumberService {
    public const DEFAULT_PATTERN = '{urut}/{code}/{jenis}/{bulan}/{tahun}';

    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * Format nomor surat resmi berdasarkan pola unit akademik:
     * Token yang didukung: {urut}, {code}, {jenis}, {bulan}, {tahun}
     * Default institusi: {urut}/{code}/{jenis}/{bulan}/{tahun}
     */
    public static function format(
        string $unitCode,
        int $year,
        int $sequence,
        ?string $pattern = null,
        string $docTypeCode = 'SRT',
        ?int $month = null
    ): string {
        $resolvedPattern = trim((string) $pattern);
        if ($resolvedPattern === '') {
            $resolvedPattern = self::DEFAULT_PATTERN;
        }

        $seqFormatted = str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        $resolvedMonth = $month ?? (int) date('n');
        $romanMonth = self::ROMAN_MONTHS[$resolvedMonth] ?? (string) $resolvedMonth;
        $resolvedDocType = trim($docTypeCode) !== '' ? trim($docTypeCode) : 'SRT';

        return strtr($resolvedPattern, [
            '{urut}'  => $seqFormatted,
            '{code}'  => $unitCode,
            '{jenis}' => $resolvedDocType,
            '{bulan}' => $romanMonth,
            '{tahun}' => (string) $year,
        ]);
    }

    /**
     * Alokasikan nomor surat resmi secara atomik (bebas race condition)
     * menggunakan pola letter_format milik Unit Akademik penerbit di basis data.
     *
     * @param int $documentId ID Dokumen transaksi
     * @param int $academicUnitId ID Unit akademik penerbit nomor
     * @param int $allocatedBy ID Pengguna penandatangan yang mengalokasikan (users.id)
     * @param int|null $year Tahun kalender (opsional, default tahun berjalan)
     * @param int|null $month Bulan kalender 1..12 (opsional, default bulan berjalan)
     * @return string Nomor surat yang dialokasikan
     */
    public static function allocate(
        int $documentId,
        int $academicUnitId,
        int $allocatedBy,
        ?int $year = null,
        ?int $month = null
    ): string {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new \RuntimeException("Koneksi database tidak tersedia.");
        }

        $year = $year ?? (int) date('Y');
        $month = $month ?? (int) date('n');

        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $resolved = self::resolveNextSequenceAndFormat($db, $documentId, $academicUnitId, $year, $month, true);
            $nextSeq = $resolved['next_seq'];
            $fullNumber = $resolved['full_number'];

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

    /**
     * Menghitung estimasi nomor surat resmi secara read-only untuk pratinjau
     * tanpa melakukan penguncian baris ataupun INSERT ke tabel letter_numbers.
     */
    public static function previewNextNumber(
        PDO $db,
        int $documentId,
        int $academicUnitId,
        ?int $year = null,
        ?int $month = null
    ): string {
        $stmtExisting = $db->prepare("
            SELECT COALESCE(
                (SELECT letter_number FROM letter_numbers WHERE document_id = :doc_id LIMIT 1),
                (SELECT NULLIF(letter_number, '') FROM documents WHERE id = :doc_id2 LIMIT 1)
            ) AS existing_number
        ");
        $stmtExisting->execute(['doc_id' => $documentId, 'doc_id2' => $documentId]);
        $existing = trim((string) ($stmtExisting->fetchColumn() ?: ''));
        if ($existing !== '') {
            return $existing;
        }

        $year = $year ?? (int) date('Y');
        $month = $month ?? (int) date('n');
        $resolved = self::resolveNextSequenceAndFormat($db, $documentId, $academicUnitId, $year, $month, false);
        return $resolved['full_number'];
    }

    /**
     * Helper internal untuk membaca pola unit akademik, kode jenis dokumen,
     * dan menghitung nomor urut berikutnya.
     *
     * @return array{next_seq: int, full_number: string}
     */
    private static function resolveNextSequenceAndFormat(
        PDO $db,
        int $documentId,
        int $academicUnitId,
        int $year,
        int $month,
        bool $lockForUpdate
    ): array {
        $stmtUnit = $db->prepare("
            SELECT code, letter_format
            FROM academic_units
            WHERE id = :id
            LIMIT 1
        ");
        $stmtUnit->execute(['id' => $academicUnitId]);
        $unitRow = $stmtUnit->fetch(PDO::FETCH_ASSOC);

        $unitCode = trim((string) ($unitRow['code'] ?? ''));
        if ($unitCode === '') {
            $unitCode = 'UNIT';
        }
        $letterFormat = trim((string) ($unitRow['letter_format'] ?? ''));

        $stmtType = $db->prepare("
            SELECT dt.code
            FROM documents d
            JOIN document_types dt ON dt.id = d.document_type_id
            WHERE d.id = :doc_id
            LIMIT 1
        ");
        $stmtType->execute(['doc_id' => $documentId]);
        $docTypeCode = trim((string) ($stmtType->fetchColumn() ?: 'SRT'));

        $forUpdateClause = $lockForUpdate ? ' FOR UPDATE' : '';
        $stmtSeq = $db->prepare("
            SELECT COALESCE(MAX(sequence_number), 0) + 1 AS next_seq
            FROM letter_numbers
            WHERE academic_unit_id = :unit_id AND year = :year{$forUpdateClause}
        ");
        $stmtSeq->execute(['unit_id' => $academicUnitId, 'year' => $year]);
        $nextSeq = (int) $stmtSeq->fetchColumn();

        $fullNumber = self::format(
            $unitCode,
            $year,
            $nextSeq,
            $letterFormat !== '' ? $letterFormat : null,
            $docTypeCode,
            $month
        );

        return [
            'next_seq'    => $nextSeq,
            'full_number' => $fullNumber,
        ];
    }
}
