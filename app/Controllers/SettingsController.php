<?php
declare(strict_types=1);

namespace App\Controllers;

/**
 * Controller Pengaturan Kredensial Penandatanganan untuk peran Mahasiswa.
 */
class SettingsController extends BaseSigningCredentialSettingsController {
    /**
     * {@inheritdoc}
     */
    protected function getRoleConfig(): array {
        return [
            'layout'                           => 'app',
            'signatureView'                    => 'mahasiswa.settings.signature',
            'pinView'                          => 'mahasiswa.settings.pin',
            'signatureRoute'                   => '/settings/signature',
            'pinRoute'                         => '/settings/pin',
            'signatureFilePrefix'              => 'sig_',
            'signatureSavedFlash'              => 'Spesimen tanda tangan digital berhasil disimpan!',
            'auditSignatureUpdatedAction'      => 'settings.signature_updated',
            'auditSignatureUpdatedDescription' => 'Memperbarui spesimen tanda tangan digital',
            'auditSignatureUpdatedChange'      => 'Spesimen tanda tangan digital diperbarui',
            'auditSignatureDeletedAction'      => 'settings.signature_deleted',
            'auditSignatureDeletedDescription' => 'Menghapus spesimen tanda tangan digital',
            'auditSignatureDeletedChange'      => 'Spesimen tanda tangan digital dihapus',
            'auditPinUpdatedAction'            => 'settings.pin_updated',
            'auditPinUpdatedDescription'       => 'Memperbarui kode PIN keamanan 6 digit',
            'auditPinUpdatedChange'            => null,
        ];
    }
}
