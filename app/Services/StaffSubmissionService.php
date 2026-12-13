<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use Core\Database;
use PDO;

/**
 * Layanan orkestrasi pengajuan dokumen resmi Staff TU yang tertaut ke Tiket Permintaan Dosen
 * dalam satu transaksi atomik agar terhindar dari dokumen yatim akibat perubahan status bersamaan.
 */
class StaffSubmissionService {
    private ?PDO $db;
    private StaffSubmission $submissionModel;
    private PermintaanDosen $requestModel;

    public function __construct(
        ?StaffSubmission $submissionModel = null,
        ?PermintaanDosen $requestModel = null,
        ?PDO $db = null
    ) {
        $this->submissionModel = $submissionModel ?? new StaffSubmission();
        $this->requestModel = $requestModel ?? new PermintaanDosen();
        $this->db = $db;
    }

    /**
     * Membuat dokumen resmi dan menautkannya ke Tiket Permintaan Dosen dalam satu transaksi atomik
     * agar perubahan status tiket bersamaan (TOCTOU) tidak meninggalkan dokumen yatim.
     *
     * @param array<string, mixed> $doc
     * @param array<int, array<string, mixed>> $steps
     * @param array<string, mixed> $version
     * @param int[] $jurusanUnitIds
     * @return array{status: 'ok'|'ticket_locked'|'error', document: ?array{id:int, code:string}}
     */
    public function createDocumentLinkedToRequest(
        array $doc,
        array $steps,
        array $version,
        int $requestId,
        int $staffUserId,
        array $jurusanUnitIds = [],
        ?PermintaanDosen $requestModel = null
    ): array {
        $connection = $this->resolveConnection();
        if (!$connection instanceof PDO) {
            return ['status' => 'error', 'document' => null];
        }

        $reqModel = $requestModel ?? $this->requestModel;
        $startedTx = !$connection->inTransaction();
        if ($startedTx) {
            $connection->beginTransaction();
            $connection->exec("SELECT set_config('signet.audit_logged', '1', true)");
        }

        try {
            $document = $this->submissionModel->createDocument($doc, $steps, $version);
            if ($document === null) {
                throw new \RuntimeException('Gagal membuat dokumen resmi.');
            }

            $linkedOk = $reqModel->linkOfficialDocument(
                $requestId,
                (int) $document['id'],
                (string) ($doc['title'] ?? ''),
                (string) $document['code'],
                $staffUserId,
                $jurusanUnitIds,
                (string) ($doc['status'] ?? 'in_verification')
            );
            if (!$linkedOk) {
                if ($startedTx && $connection->inTransaction()) {
                    $connection->rollBack();
                }
                return ['status' => 'ticket_locked', 'document' => null];
            }

            if ($startedTx && $connection->inTransaction()) {
                $connection->commit();
            }

            return ['status' => 'ok', 'document' => $document];
        } catch (\Throwable $e) {
            if ($startedTx && $connection->inTransaction()) {
                $connection->rollBack();
            }
            error_log('[StaffSubmissionService::createDocumentLinkedToRequest] ' . $e->getMessage());
            return ['status' => 'error', 'document' => null];
        }
    }

    private function resolveConnection(): ?PDO {
        return $this->db ?? Database::getInstance()->getConnection();
    }
}
