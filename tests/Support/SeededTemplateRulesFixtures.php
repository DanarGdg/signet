<?php
declare(strict_types=1);

namespace Tests\Support;

/**
 * Nilai referensi independen (sumber kebenaran dari database/seeds.sql) untuk pengujian
 * aturan pengeditan dan penanda sistem template REC-LOMBA (ID 7) dan SBM-01 (ID 10).
 */
final class SeededTemplateRulesFixtures {
    public const STANDARD_FORMAT_RULES = [
        'Times New Roman 12 • Kertas A4',
        'Simpan dan unggah dalam format PDF maksimal 5 MB',
    ];

    public const REC_LOMBA = [
        'editable_rules' => [
            'Nama, NIM, dan program studi peserta',
            'Nama kompetisi, penyelenggara, dan tanggal pelaksanaan',
            'Judul karya atau kategori lomba',
        ],
        'restricted_rules' => [
            'Kop surat resmi dan logo PNJ',
            'Susunan paragraf rekomendasi pimpinan',
            'Blok tanda tangan Kajur dan penanda sistem',
        ],
        'format_rules'        => self::STANDARD_FORMAT_RULES,
        'system_placeholders' => ['{{nomor_surat}}', '{{ttd_kajur}}', '{{qr_verifikasi}}'],
    ];

    public const SBM_01 = [
        'editable_rules' => [
            'Nama lengkap, NIM, dan program studi',
            'Tanggal pernyataan bebas pustaka',
        ],
        'restricted_rules' => [
            'Kop dan judul surat pernyataan',
            'Isi pernyataan bebas pinjaman perpustakaan',
            'Penanda tanda tangan mandiri dan QR verifikasi',
        ],
        'format_rules'        => self::STANDARD_FORMAT_RULES,
        'system_placeholders' => ['{{ttd_saya}}', '{{qr_verifikasi}}'],
    ];
}
