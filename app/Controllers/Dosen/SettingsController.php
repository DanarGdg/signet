<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use App\Controllers\BaseSigningCredentialSettingsController;

/**
 * Controller Pengaturan Kredensial Penandatanganan untuk peran Dosen.
 */
class SettingsController extends BaseSigningCredentialSettingsController {
    /**
     * {@inheritdoc}
     */
    protected function getRoleConfig(): array {
        return [
            'layout'                           => 'dosen',
            'signatureView'                    => 'dosen.pengaturan.tanda-tangan',
            'pinView'                          => 'dosen.pengaturan.keamanan-pin',
            'signatureRoute'                   => '/dosen/pengaturan/tanda-tangan',
            'pinRoute'                         => '/dosen/pengaturan/keamanan-pin',
            'signatureFilePrefix'              => 'sig_dosen_',
            'signatureSavedFlash'              => 'Spesimen tanda tangan digital dosen berhasil disimpan!',
            'auditSignatureUpdatedAction'      => 'dosen.settings.signature_updated',
            'auditSignatureUpdatedDescription' => 'Dosen memperbarui spesimen tanda tangan digital',
            'auditSignatureUpdatedChange'      => 'Spesimen tanda tangan digital dosen diperbarui',
            'auditSignatureDeletedAction'      => 'dosen.settings.signature_deleted',
            'auditSignatureDeletedDescription' => 'Dosen menghapus spesimen tanda tangan digital',
            'auditSignatureDeletedChange'      => 'Spesimen tanda tangan digital dosen dihapus',
            'auditPinUpdatedAction'            => 'dosen.settings.pin_updated',
            'auditPinUpdatedDescription'       => 'Dosen memperbarui kode PIN keamanan 6 digit',
            'auditPinUpdatedChange'            => 'Kredensial PIN keamanan 6 digit diperbarui',
        ];
    }
}
