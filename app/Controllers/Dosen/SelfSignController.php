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
            'route_prefix'           => '/dosen/tanda-tangan-sendiri',
            'draft_session_key'      => 'dosen_self_sign_draft',
            'layout'                 => 'dosen',
            'index_view'             => 'dosen.tanda-tangan-sendiri.index',
            'create_view'            => 'dosen.tanda-tangan-sendiri.create',
            'index_extra_data'       => [
                'breadcrumbs' => [
                    ['label' => 'Tanda Tangan Sendiri'],
                ],
                'stylesheets' => ['css/self-sign.css'],
            ],
            'create_extra_data'      => [
                'breadcrumbs' => [
                    ['label' => 'Tanda Tangan Sendiri', 'url' => '/dosen/tanda-tangan-sendiri'],
                    ['label' => 'Tandatangani Dokumen'],
                ],
                'stylesheets' => ['css/self-sign.css'],
            ],
            'output_prefix'          => 'signed_dosen_',
            'default_signer_label'   => 'Dosen',
            'applicant_type'         => 'dosen',
            'default_document_title' => 'Dokumen_Tanda_Tangan_Mandiri_Dosen.pdf',
            'audit_event'            => 'dosen.self_sign.signed',
            'audit_message_prefix'   => 'Dosen menandatangani dokumen mandiri',
        ];
    }
}
