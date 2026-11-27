<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\AcademicUnit;
use App\Models\DocumentType;

/**
 * Presenter untuk menyusun data tampilan alur dokumen (subjudul dinamis, stepper
 * mulai langkah 1. tanpa Diajukan & ditutup Selesai, serta path/label CTA utama)
 * pada halaman detail template Mahasiswa.
 */
final class TemplateDetailPresenter {
    /**
     * Menyusun subjudul dinamis untuk kartu Alur Dokumen berdasarkan kategori,
     * Lingkup Pemeriksaan, dan Unit Akademik pemilik tanpa mengulang prefiks unit.
     *
     * @param array<string, mixed> $template
     */
    public static function resolveFlowSubtitle(array $template): string {
        $category = DocumentType::resolveCategory($template);
        $nonPejabatMeta = DocumentType::getNonPejabatCategoryMeta($category);
        if ($nonPejabatMeta !== null) {
            return $nonPejabatMeta['flow_subtitle'];
        }

        $reviewScope = strtolower(trim((string) ($template['review_scope'] ?? '')));
        $unitType = strtolower(trim((string) ($template['academic_unit_type'] ?? '')));
        $unitName = trim((string) ($template['academic_unit_name'] ?? $template['unit_name'] ?? ''));

        $isGenericUnit = $unitName === ''
            || in_array(strtolower($unitName), ['semua prodi', 'semua unit'], true);

        if ($isGenericUnit) {
            return match ($reviewScope) {
                DocumentType::REVIEW_SCOPE_JURUSAN => 'Sesuai pengaturan Jurusan',
                DocumentType::REVIEW_SCOPE_PRODI   => 'Sesuai pengaturan Prodi',
                default                            => 'Sesuai pengaturan alur dokumen',
            };
        }

        return 'Sesuai pengaturan ' . AcademicUnit::formatDisplayLabel($unitName, $unitType, $reviewScope);
    }

    /**
     * Menyiapkan data tampilan alur dokumen dan tombol aksi utama untuk halaman detail template.
     *
     * @param array<string, mixed> $template
     * @param array<int, array<string, mixed>> $routeSteps
     * @return array{
     *     subtitle: string,
     *     steps: array<int, array{label: string, sub: string, badge: ?string, is_final: bool, number: ?int}>,
     *     primary_action_path: string,
     *     primary_action_label: string
     * }
     */
    public static function resolveDetailFlowPresentation(array $template, array $routeSteps = []): array {
        $category = DocumentType::resolveCategory($template);
        $docTypeId = (int) ($template['document_type_id'] ?? 1);
        $nonPejabatMeta = DocumentType::getNonPejabatCategoryMeta($category);

        $steps = [];
        $stepNumber = 0;
        foreach ($routeSteps as $rs) {
            $label = trim((string) ($rs['label'] ?? ''));
            if ($label === '' || strcasecmp($label, 'Diajukan') === 0) {
                continue;
            }
            $isFinal = ($rs['type'] ?? '') === 'end' || strcasecmp($label, 'Selesai') === 0;
            $steps[] = [
                'label'    => $label,
                'sub'      => (string) ($rs['sub'] ?? ''),
                'badge'    => !empty($rs['badge']) ? (string) $rs['badge'] : null,
                'is_final' => $isFinal,
                'number'   => $isFinal ? null : ++$stepNumber,
            ];
        }

        $lastStep = end($steps);
        if (!$lastStep || !$lastStep['is_final']) {
            $steps[] = [
                'label'    => 'Selesai',
                'sub'      => 'Dokumen dapat diunduh',
                'badge'    => null,
                'is_final' => true,
                'number'   => null,
            ];
        }

        return [
            'subtitle'             => self::resolveFlowSubtitle($template),
            'steps'                => $steps,
            'primary_action_path'  => $nonPejabatMeta['primary_action_path']
                ?? ('/submissions/create?type=' . $docTypeId),
            'primary_action_label' => $nonPejabatMeta['primary_action_label']
                ?? 'Ajukan dengan Jenis Ini',
        ];
    }
}
