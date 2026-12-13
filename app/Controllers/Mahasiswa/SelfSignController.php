<?php
declare(strict_types=1);

namespace App\Controllers\Mahasiswa;

use App\Controllers\BaseSelfSignController;

/**
 * Controller Tanda Tangan Mandiri untuk peran Mahasiswa.
 */
class SelfSignController extends BaseSelfSignController {
    protected function getSelfSignConfig(): array {
        return [
            'routePrefix'          => '/self-sign',
            'draftSessionKey'      => 'self_sign_draft',
            'layout'               => 'app',
            'indexView'            => 'mahasiswa.self-sign.index',
            'createView'           => 'mahasiswa.self-sign.create',
            'indexExtraData'       => [],
            'createExtraData'      => [],
            'outputPrefix'         => 'signed_',
            'defaultSignerLabel'   => 'Mahasiswa',
            'applicantType'        => 'mahasiswa',
            'defaultDocumentTitle' => 'Surat_Pernyataan_Mandiri.pdf',
            'auditEvent'           => 'self_sign.signed',
            'auditMessagePrefix'   => 'Menandatangani dokumen mandiri',
        ];
    }
}
