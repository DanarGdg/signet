<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\AttachmentStorageException;
use App\Helpers\FileUpload;
use App\Models\LampiranPermintaanDosen;
use App\Models\PermintaanDosen;
use Core\Database;
use PDO;

/**
 * Layanan orkestrasi Tiket Permintaan Dosen beserta penyimpanan Lampiran Permintaan Dosen
 * dalam satu transaksi basis data atomik dan pembersihan berkas saat rollback.
 */
class PermintaanDosenService {
    private ?PDO $db;
    private PermintaanDosen $requestModel;
    private LampiranPermintaanDosen $lampiranModel;

    public function __construct(
        ?PermintaanDosen $requestModel = null,
        ?LampiranPermintaanDosen $lampiranModel = null,
        ?PDO $db = null
    ) {
        $this->requestModel = $requestModel ?? new PermintaanDosen();
        $this->lampiranModel = $lampiranModel ?? new LampiranPermintaanDosen();
        $this->db = $db;
    }

    /**
     * Membuat Tiket Permintaan Dosen beserta seluruh Lampiran Permintaan Dosen dalam satu transaksi atomik.
     * Membatalkan transaksi dan menghapus berkas tersimpan bila terjadi kegagalan penyimpanan.
     *
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $validatedAttachments
     * @param callable|null $attachmentStorer Opsional pengganti FileUpload::storeLecturerAttachments untuk pengujian terisolasi
     * @return array{id:int, request_code:string, stored_attachments: array<int, array<string, mixed>>}
     */
    public function createRequestWithAttachments(
        array $data,
        array $validatedAttachments = [],
        ?callable $attachmentStorer = null,
        ?LampiranPermintaanDosen $lampiranModel = null
    ): array {
        $connection = $this->resolveConnection();
        if (!$connection instanceof PDO) {
            throw new \RuntimeException('Koneksi database tidak tersedia.');
        }

        $attachmentModel = $lampiranModel ?? $this->lampiranModel;
        $storeAttachments = $attachmentStorer ?? static fn (array $files): array => FileUpload::storeLecturerAttachments($files);
        $startedTx = !$connection->inTransaction();
        if ($startedTx) {
            $connection->beginTransaction();
        }

        $storedAttachments = [];
        try {
            $created = $this->requestModel->createRequest($data);
            $requestId = (int) ($created['id'] ?? 0);
            $requestCode = (string) ($created['request_code'] ?? '');

            if ($validatedAttachments !== []) {
                $storeResult = $storeAttachments($validatedAttachments);
                if (empty($storeResult['success'])) {
                    throw new AttachmentStorageException((string) ($storeResult['error'] ?? 'Gagal menyimpan berkas lampiran.'));
                }
                $storedAttachments = is_array($storeResult['stored'] ?? null) ? $storeResult['stored'] : [];
                foreach ($storedAttachments as $storedItem) {
                    $attachmentModel->addAttachment($requestId, $storedItem);
                }
            }

            if ($startedTx && $connection->inTransaction()) {
                $connection->commit();
            }

            return [
                'id'                 => $requestId,
                'request_code'       => $requestCode,
                'stored_attachments' => $storedAttachments,
            ];
        } catch (\Throwable $e) {
            if ($startedTx && $connection->inTransaction()) {
                $connection->rollBack();
            }
            foreach ($storedAttachments as $storedItem) {
                FileUpload::deleteStoredFile((string) ($storedItem['file_path'] ?? ''));
            }
            throw $e;
        }
    }

    private function resolveConnection(): ?PDO {
        return $this->db ?? Database::getInstance()->getConnection();
    }
}
