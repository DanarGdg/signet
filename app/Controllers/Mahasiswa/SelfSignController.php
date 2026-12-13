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
            'route_prefix'           => '/self-sign',
            'draft_session_key'      => 'self_sign_draft',
            'layout'                 => 'app',
            'index_view'             => 'mahasiswa.self-sign.index',
            'create_view'            => 'mahasiswa.self-sign.create',
            'index_extra_data'       => [],
            'create_extra_data'      => [],
            'output_prefix'          => 'signed_',
            'default_signer_label'   => 'Mahasiswa',
            'applicant_type'         => 'mahasiswa',
            'default_document_title' => 'Surat_Pernyataan_Mandiri.pdf',
            'audit_event'            => 'self_sign.signed',
            'audit_message_prefix'   => 'Menandatangani dokumen mandiri',
        ];
    }
}
