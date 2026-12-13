<?php
declare(strict_types=1);

namespace Tests\Support;

/**
 * Nilai referensi independen (sumber kebenaran dari database/seeds.sql) untuk pengujian
 * pratinjau PDF, aturan pengeditan, penanda sistem, serta matriks katalog template Mahasiswa.
 */
final class SeededTemplateFixtures {
    /**
     * Berkas PDF pratinjau fisik bawaan untuk Magang TI (ID 1), REC-LOMBA (ID 7), dan SBM-01 (ID 10).
     *
     * @var array<int, string>
     */
    public const SEEDED_PDF_TEMPLATES = [
        1  => 'template_pengantar_magang_prodi_TI.pdf',
        7  => 'template_rekomendasi_lomba_jtik.pdf',
        10 => 'template_bebas_pustaka_mandiri.pdf',
    ];

    /**
     * Berkas DOCX utama fisik bawaan untuk Magang TI (ID 1), REC-LOMBA (ID 7), dan SBM-01 (ID 10).
     *
     * @var array<int, string>
     */
    public const SEEDED_DOCX_TEMPLATES = [
        1  => 'template_pengantar_magang_prodi_TI.docx',
        7  => 'template_rekomendasi_lomba_jtik.docx',
        10 => 'template_bebas_pustaka_mandiri.docx',
    ];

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
        'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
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
        'system_placeholders' => ['{{ttd}}', '{{qr_verifikasi}}'],
    ];

    /**
     * Matriks ekspektasi katalog Mahasiswa TI (unit 2) dari database/seeds.sql:
     * judul template, badge kategori fungsional, dan langkah ALUR PENGESAHAN.
     */
    public const TI_CATALOG_EXPECTATIONS = [
        1 => [
            'title' => 'Surat Pengantar Magang - D4 Teknik Informatika',
            'badge' => 'Magang',
            'steps' => ['Diperiksa TU', 'Kaprodi', 'Kajur'],
        ],
        6 => [
            'title' => 'Surat Keterangan Mahasiswa Aktif JTIK',
            'badge' => 'Keterangan',
            'steps' => ['Diperiksa TU', 'Kajur'],
        ],
        7 => [
            'title' => 'Surat Rekomendasi Lomba JTIK',
            'badge' => 'Kegiatan',
            'steps' => ['Diperiksa TU', 'Kajur'],
        ],
        8 => [
            'title' => 'Surat Persetujuan MBKM JTIK',
            'badge' => 'Kegiatan',
            'steps' => ['Diperiksa TU', 'Kaprodi'],
        ],
        9 => [
            'title' => 'Persetujuan Pembimbing Tugas Akhir JTIK',
            'badge' => 'Akademik',
            'steps' => ['Dosen'],
        ],
        10 => [
            'title' => 'Surat Bebas Perpustakaan Mandiri',
            'badge' => 'Akademik',
            'steps' => ['Tanda Tangan Mandiri'],
        ],
    ];
}
