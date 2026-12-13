<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class DocumentVersion extends Model {
    protected string $table = 'document_versions';

    public function getByDocumentId(int $documentId): array {
        $stmt = $this->db->prepare("
            SELECT dv.*, 
                   dv.version_number AS version_no,
                   dv.change_notes AS note,
                   COALESCE(st.name, sf.name, lc.name, 'Pengguna') AS uploader_name, 
                   u.role AS uploader_role
            FROM {$this->table} dv
            LEFT JOIN users u ON dv.uploaded_by = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN lecturers lc ON u.id = lc.user_id
            WHERE dv.document_id = :doc_id
            ORDER BY dv.version_number DESC
        ");
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil versi berkas paling mutakhir berdasarkan ID dokumen.
     */
    public function getLatestByDocumentId(int $documentId): ?array {
        $stmt = $this->db->prepare("
            SELECT dv.*, 
                   dv.version_number AS version_no,
                   dv.change_notes AS note,
                   COALESCE(st.name, sf.name, lc.name, 'Pengguna') AS uploader_name, 
                   u.role AS uploader_role
            FROM {$this->table} dv
            LEFT JOIN users u ON dv.uploaded_by = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN lecturers lc ON u.id = lc.user_id
            WHERE dv.document_id = :doc_id
            ORDER BY dv.version_number DESC
            LIMIT 1
        ");
        $stmt->execute(['doc_id' => $documentId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Mengambil versi berkas spesifik berdasarkan ID dokumen dan nomor versi.
     */
    public function getByDocumentIdAndVersion(int $documentId, int $versionNumber): ?array {
        $stmt = $this->db->prepare("
            SELECT dv.*, 
                   dv.version_number AS version_no,
                   dv.change_notes AS note,
                   COALESCE(st.name, sf.name, lc.name, 'Pengguna') AS uploader_name, 
                   u.role AS uploader_role
            FROM {$this->table} dv
            LEFT JOIN users u ON dv.uploaded_by = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN lecturers lc ON u.id = lc.user_id
            WHERE dv.document_id = :doc_id AND dv.version_number = :ver_num
            LIMIT 1
        ");
        $stmt->execute(['doc_id' => $documentId, 'ver_num' => $versionNumber]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Memformat daftar versi berkas menjadi opsi dropdown berlabel peran yang seragam
     * untuk portal Staff, Mahasiswa, dan Dosen.
     *
     * @param array<int, array<string, mixed>> $versions
     * @return array<int, array<string, mixed>>
     */
    public static function formatVersionOptions(array $versions): array {
        if (empty($versions)) {
            return [];
        }

        $latestVer = 0;
        foreach ($versions as $v) {
            $num = (int) ($v['version_number'] ?? $v['version_no'] ?? 1);
            if ($num > $latestVer) {
                $latestVer = $num;
            }
        }

        $options = [];
        foreach ($versions as $v) {
            $verNum = (int) ($v['version_number'] ?? $v['version_no'] ?? 1);
            $role = strtolower(trim((string) ($v['uploader_role'] ?? '')));
            $isFinal = !empty($v['is_final']);

            if ($isFinal) {
                $roleLabel = 'Dokumen Sah (Final)';
            } elseif (in_array($role, ['staff_tu', 'admin', 'master_admin'], true)) {
                $roleLabel = 'Perbaikan Staff TU';
            } elseif ($verNum === 1) {
                $roleLabel = 'Pengajuan Awal';
            } elseif ($role === 'dosen') {
                $roleLabel = 'Revisi Dosen';
            } else {
                $roleLabel = 'Revisi Pemohon';
            }

            $isLatest = ($verNum === $latestVer);
            $options[] = [
                'value'              => (string) $verNum,
                'version_number'     => $verNum,
                'label'              => "v{$verNum} — {$roleLabel}" . ($isLatest ? ' (Terbaru)' : ''),
                'role_label'         => $roleLabel,
                'is_latest'          => $isLatest,
                'is_final'           => $isFinal,
                'is_partial_current' => false,
                'file_path'          => (string) ($v['file_path'] ?? ''),
                'file_size'          => (int) ($v['file_size'] ?? 0),
                'uploader_role'      => $role,
                'uploader_name'      => (string) ($v['uploader_name'] ?? ''),
                'note'               => (string) ($v['note'] ?? $v['change_notes'] ?? ''),
                'created_at'         => (string) ($v['created_at'] ?? ''),
            ];
        }

        return $options;
    }

    /**
     * Menentukan apakah dokumen berada pada kondisi bertanda tangan parsial:
     * 1. Belum berstatus final (`signed` / `completed`).
     * 2. Berkas aktif (`documents.file_path`) berbeda dari versi draf terakhir di `document_versions`.
     * 3. Sudah memiliki minimal satu tanda tangan digital tersimpan di tabel `signatures`.
     */
    public function isPartiallySignedForDocument(array $document, array $versions = []): bool {
        return self::isPartiallySigned($this->db, $document, $versions);
    }

    public static function isPartiallySigned(PDO $db, array $document, array $versions = []): bool {
        $docStatus = strtolower(trim((string) ($document['document_status'] ?? '')));
        $rawStatus = strtolower(trim((string) ($document['raw_status'] ?? '')));
        $status = strtolower(trim((string) ($document['status'] ?? '')));
        $finalStatuses = ['signed', 'completed', 'selesai', 'selesai & sah'];
        if (
            in_array($docStatus, $finalStatuses, true)
            || in_array($rawStatus, $finalStatuses, true)
            || in_array($status, $finalStatuses, true)
        ) {
            return false;
        }

        $docId = (int) ($document['id'] ?? 0);
        if ($docId <= 0) {
            return false;
        }

        $latestVer = !empty($versions) ? $versions[0] : null;
        if ($latestVer === null) {
            $stmtVer = $db->prepare("
                SELECT file_path
                FROM document_versions
                WHERE document_id = :doc_id
                ORDER BY version_number DESC
                LIMIT 1
            ");
            $stmtVer->execute(['doc_id' => $docId]);
            $latestVer = $stmtVer->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        if ($latestVer === null) {
            return false;
        }

        $normalizePath = static fn (string $path): string => ltrim(str_replace('\\', '/', trim($path)), './');
        $activePath = $normalizePath((string) ($document['file_path'] ?? ''));
        $latestVersionPath = $normalizePath((string) ($latestVer['file_path'] ?? ''));
        if ($activePath === '' || $latestVersionPath === '' || $activePath === $latestVersionPath) {
            return false;
        }

        $stmtSig = $db->prepare("
            SELECT 1
            FROM signatures
            WHERE document_id = :doc_id
              AND signature_type = 'digital'
            LIMIT 1
        ");
        $stmtSig->execute(['doc_id' => $docId]);
        return (bool) $stmtSig->fetchColumn();
    }

    /**
     * Menyusun opsi dropdown Versi Berkas termasuk opsi default
     * "Dokumen Terkini (Tanda Tangan Parsial)" saat dokumen bertanda tangan parsial.
     *
     * @param array<int, array<string, mixed>> $versions
     * @return array<int, array<string, mixed>>
     */
    public static function buildVersionSelectorOptions(
        array $versions,
        bool $isPartiallySigned = false,
        ?array $document = null
    ): array {
        $options = self::formatVersionOptions($versions);
        if (!$isPartiallySigned) {
            return $options;
        }

        foreach ($options as &$opt) {
            if (!empty($opt['is_latest'])) {
                $opt['is_latest'] = false;
                $opt['label'] = preg_replace('/\s*\(Terbaru\)$/', '', (string) ($opt['label'] ?? ''));
            }
        }
        unset($opt);

        $activePath = (string) ($document['file_path'] ?? '');
        $activeSize = ($document !== null && function_exists('resolve_document_file_size'))
            ? resolve_document_file_size($document, null)
            : 0;

        array_unshift($options, [
            'value'              => 'current',
            'version_number'     => 0,
            'label'              => 'Dokumen Terkini (Tanda Tangan Parsial)',
            'role_label'         => 'Tanda Tangan Parsial',
            'is_latest'          => true,
            'is_final'           => false,
            'is_partial_current' => true,
            'file_path'          => $activePath,
            'file_size'          => $activeSize,
            'uploader_role'      => '',
            'uploader_name'      => '',
            'note'               => '',
            'created_at'         => '',
        ]);

        return $options;
    }

    /**
     * Menyusun peta metadata pratinjau & unduh per opsi versi untuk JavaScript di halaman detail
     * (Dosen, Mahasiswa, Staff TU Antrean, Staff TU Pengajuan Saya).
     *
     * @param array<int, array<string, mixed>> $versionOptions
     * @param array<string, mixed> $document
     * @param callable(bool, int):string $previewUrlBuilder
     * @param callable(bool, int):string $downloadUrlBuilder
     * @param callable(array<string, mixed>, bool, int):array<string, mixed>|null $extraBuilder
     * @return array<string, array<string, mixed>>
     */
    public static function buildVersionPreviewMap(
        array $versionOptions,
        array $document,
        callable $previewUrlBuilder,
        callable $downloadUrlBuilder,
        string $fallbackFileName = 'dokumen.pdf',
        string $fallbackSizeText = '0 KB',
        ?callable $extraBuilder = null
    ): array {
        $map = [];
        foreach ($versionOptions as $opt) {
            $valKey = (string) ($opt['value'] ?? $opt['version_number'] ?? '');
            $isCurrentPartial = !empty($opt['is_partial_current']);
            $vNo = (int) ($opt['version_number'] ?? 0);
            $vPath = (string) ($opt['file_path'] ?? '');
            $vName = $vPath !== '' ? basename($vPath) : $fallbackFileName;
            $vSize = function_exists('resolve_document_file_size')
                ? ($isCurrentPartial ? resolve_document_file_size($document, null) : resolve_document_file_size($document, $opt))
                : (int) ($opt['file_size'] ?? 0);
            $vSizeText = ($vSize > 0 && function_exists('format_file_size'))
                ? format_file_size($vSize)
                : $fallbackSizeText;

            $entry = [
                'url'          => $previewUrlBuilder($isCurrentPartial, $vNo),
                'download_url' => $downloadUrlBuilder($isCurrentPartial, $vNo),
                'name'         => $vName,
                'size'         => '· ' . $vSizeText,
                'info'         => $vName . ' · ' . $vSizeText,
            ];
            if ($extraBuilder !== null) {
                $entry = array_merge($entry, $extraBuilder($opt, $isCurrentPartial, $vNo));
            }
            $map[$valKey] = $entry;
        }

        return $map;
    }
}
