<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\FileUpload;
use Core\Database;
use PDO;

/**
 * Layanan persistensi pengajuan massal Staff TU.
 * Mengorkestrasi transaksi PostgreSQL atomik, penyimpanan berkas PDF,
 * verifikasi langkah persetujuan pertama, dan pembersihan berkas saat rollback.
 */
class BatchSubmissionService {
    private ?PDO $db;

    public function __construct(?PDO $db = null) {
        $this->db = $db;
    }

    /**
     * Memeriksa apakah koneksi database aktif dan siap memproses pengajuan massal.
     */
    public function isDatabaseAvailable(): bool {
        return $this->resolveConnection() instanceof PDO;
    }

    /**
     * Menyimpan seluruh dokumen massal tervalidasi dalam satu transaksi atomik
     * dengan flag konfigurasi sesi audit agar trigger PL/pgSQL tidak menulis duplikat DB_INSERT_DOCUMENT.
     *
     * @param array<string, mixed> $docType
     * @param array<int, array<string, mixed>> $positions
     * @param array<int, array<string, mixed>> $validatedDocuments
     * @param callable|null $filePersister Opsional pengganti FileUpload::handlePdfUpload untuk pengujian terisolasi
     * @return array<int, array<string, mixed>>
     */
    public function persistBatchDocuments(
        int $userId,
        array $docType,
        array $positions,
        array $validatedDocuments,
        ?callable $filePersister = null,
        ?PDO $db = null
    ): array {
        $connection = $db ?? $this->resolveConnection();
        if (!$connection instanceof PDO) {
            throw new \RuntimeException('Koneksi database tidak tersedia. Tidak ada dokumen yang diajukan.');
        }

        $typeId = (int) ($docType['id'] ?? 0);
        $storeFile = $filePersister ?? static fn (array $file): array => FileUpload::handlePdfUpload($file);
        $storedPaths = [];
        $createdDocuments = [];
        $startedTx = !$connection->inTransaction();

        try {
            if ($startedTx) {
                $connection->beginTransaction();
            }
            $connection->exec("SELECT set_config('signet.audit_logged', '1', true)");

            foreach ($validatedDocuments as $document) {
                $file = $document['file'];
                $student = $document['student'];
                $studentRouteSteps = $document['route_steps'];
                $initialStatus = $studentRouteSteps[0]['action_type'] === 'sign'
                    ? 'waiting_signature'
                    : 'in_verification';
                $upload = $storeFile($file);
                if (!$upload['success'] || empty($upload['path']) || empty($upload['size'])) {
                    throw new \RuntimeException((string) ($upload['error'] ?? 'Gagal menyimpan salah satu berkas.'));
                }
                if ($filePersister === null) {
                    $storedPaths[] = (string) $upload['path'];
                }

                $title = (string) $docType['name'] . ' — ' . (string) $student['name'];
                $documentId = DocumentWorkflow::createSubmission([
                    'title'                      => $title,
                    'subject'                    => 'Pengajuan Massal',
                    'document_type_id'           => $typeId,
                    'created_by'                 => $userId,
                    'applicant_type'             => 'mahasiswa',
                    'applicant_user_id'          => (int) $student['user_id'],
                    'applicant_academic_unit_id' => (int) $student['academic_unit_id'],
                    'route_type'                 => 'pejabat',
                    'status'                     => $initialStatus,
                    'current_step'               => 1,
                    'notes'                      => 'Pengajuan massal oleh Staff TU. Pemeriksaan TU dilewati.',
                    'change_notes'               => 'Pengajuan massal berkas PDF',
                ], $studentRouteSteps, $userId, (string) $upload['path'], (int) $upload['size']);

                $firstRouteStep = $studentRouteSteps[0];
                $expectedFirstMarker = $firstRouteStep['action_type'] === 'sign'
                    ? ($firstRouteStep['signature_marker'] ?? null)
                    : null;
                $this->assertPersistedFirstStep(
                    $connection,
                    $documentId,
                    $firstRouteStep,
                    $initialStatus,
                    $expectedFirstMarker !== null ? (string) $expectedFirstMarker : null
                );

                $submissionCode = $this->findSubmissionCode($connection, $documentId);
                $firstPosition = $positions[(int) ($studentRouteSteps[0]['position_id'] ?? 0)] ?? null;
                $firstRole = (string) $studentRouteSteps[0]['role_label'];
                $firstSigner = (string) ($firstPosition['holder_name'] ?? ($studentRouteSteps[0]['holder_name'] ?? $firstRole));
                if (trim($firstSigner) === '') {
                    $firstSigner = $firstRole;
                }

                $createdDocuments[] = [
                    'id'              => $documentId,
                    'submission_code' => $submissionCode,
                    'title'           => (string) $docType['name'],
                    'fileName'        => (string) $file['name'],
                    'studentName'     => (string) $student['name'],
                    'nim'             => (string) $student['nim'],
                    'status'          => $initialStatus,
                    'targetSigner'    => $firstSigner . ' (' . $firstRole . ')',
                    'createdAt'       => date('d M Y, H:i') . ' WIB',
                ];
            }

            if ($startedTx && $connection->inTransaction()) {
                $connection->commit();
            }

            return $createdDocuments;
        } catch (\Throwable $e) {
            if ($startedTx && $connection->inTransaction()) {
                $connection->rollBack();
            }
            $this->removeStoredFiles($storedPaths);
            throw $e;
        }
    }

    private function resolveConnection(): ?PDO {
        return $this->db ?? Database::getInstance()->getConnection();
    }

    /**
     * Memastikan langkah pertama yang tersimpan di database sesuai pejabat, aksi, dan penanda target.
     *
     * @param array<string, mixed> $firstRouteStep
     */
    private function assertPersistedFirstStep(
        PDO $connection,
        int $documentId,
        array $firstRouteStep,
        string $initialStatus,
        ?string $expectedFirstMarker
    ): void {
        $persistedFirstStep = $connection->prepare("
            SELECT d.status, d.current_step, das.approver_user_id, das.action_type, das.signature_marker
            FROM documents d
            JOIN document_approval_steps das
              ON das.document_id = d.id AND das.step_order = 1
            WHERE d.id = :document_id
            LIMIT 1
        ");
        $persistedFirstStep->execute(['document_id' => $documentId]);
        $persisted = $persistedFirstStep->fetch(PDO::FETCH_ASSOC);
        $persistedMarker = isset($persisted['signature_marker']) && $persisted['signature_marker'] !== null
            ? (string) $persisted['signature_marker']
            : null;
        if (
            !$persisted
            || (int) $persisted['current_step'] !== 1
            || (int) $persisted['approver_user_id'] !== (int) $firstRouteStep['approver_user_id']
            || (string) $persisted['action_type'] !== (string) $firstRouteStep['action_type']
            || (string) $persisted['status'] !== $initialStatus
            || $persistedMarker !== $expectedFirstMarker
        ) {
            throw new \RuntimeException('Langkah pertama alur tidak tersimpan sesuai pejabat tujuan.');
        }
    }

    private function findSubmissionCode(PDO $connection, int $documentId): string {
        $codeQuery = $connection->prepare('SELECT submission_code FROM documents WHERE id = ? LIMIT 1');
        $codeQuery->execute([$documentId]);
        return (string) $codeQuery->fetchColumn();
    }

    /**
     * Menghapus berkas yang sudah disimpan beserta folder kosongnya saat rollback.
     *
     * @param string[] $relativePaths
     */
    public function removeStoredFiles(array $relativePaths): void {
        foreach ($relativePaths as $relativePath) {
            FileUpload::deleteStoredFile((string) $relativePath, true);
        }
    }
}
