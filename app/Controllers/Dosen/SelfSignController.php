<?php
declare(strict_types=1);

namespace App\Controllers\Dosen;

use App\Controllers\BaseSelfSignController;

/**
 * Controller Tanda Tangan Mandiri untuk peran Dosen.
 */
class SelfSignController extends BaseSelfSignController {
    protected function getSelfSignConfig(): array {
        return [
            'routePrefix'          => '/dosen/tanda-tangan-sendiri',
            'draftSessionKey'      => 'dosen_self_sign_draft',
            'layout'               => 'dosen',
            'indexView'            => 'dosen.tanda-tangan-sendiri.index',
            'createView'           => 'dosen.tanda-tangan-sendiri.create',
            'indexExtraData'       => [
                'breadcrumbs' => [
                    ['label' => 'Tanda Tangan Sendiri'],
                ],
                'stylesheets' => ['css/self-sign.css'],
            ],
            'createExtraData'      => [
                'breadcrumbs' => [
                    ['label' => 'Tanda Tangan Sendiri', 'url' => '/dosen/tanda-tangan-sendiri'],
                    ['label' => 'Tandatangani Dokumen'],
                ],
                'stylesheets' => ['css/self-sign.css'],
            ],
            'outputPrefix'         => 'signed_dosen_',
            'defaultSignerLabel'   => 'Dosen',
            'applicantType'        => 'dosen',
            'defaultDocumentTitle' => 'Dokumen_Tanda_Tangan_Mandiri_Dosen.pdf',
            'auditEvent'           => 'dosen.self_sign.signed',
            'auditMessagePrefix'   => 'Dosen menandatangani dokumen mandiri',
        ];
    }
}
