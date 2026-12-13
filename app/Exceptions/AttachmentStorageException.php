<?php
declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Pengecualian khusus ketika penyimpanan berkas Lampiran Permintaan Dosen gagal.
 */
class AttachmentStorageException extends RuntimeException {
}
