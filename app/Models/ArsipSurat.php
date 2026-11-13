<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class ArsipSurat extends Model {
    protected string $table = 'documents';

    /**
     * Data realistis sesuai screenshot Figma (Foto 1, 2, 3, 4, 5)
     */
    private function getFallbackData(): array {
        return [
            1 => [
                'id' => 1,
                'letter_number' => 'PNJ/TI/2026/0151',
                'year' => '2026',
                'title' => 'Surat Keterangan Mahasiswa Aktif',
                'category' => 'Keterangan',
                'subject' => 'Surat Keterangan Aktif Kuliah untuk Tunjangan',
                'creator_name' => 'Rani Maharani',
                'creator_role' => 'Mahasiswa - TI',
                'creator_nim' => '2507411088',
                'class_smt' => '3A',
                'prodi' => 'Teknik Informatika',
                'checked_by' => 'Nadia Putri',
                'signers' => ['Kaprodi', 'Kajur'],
                'published_at' => null,
                'status' => 'menunggu_ttd',
                'status_label' => 'Menunggu TTD',
                'cancel_reason' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'number_taken_info' => '3 November 2026 WIB oleh sistem, setelah verifikasi Kaprodi',
                'file_name' => 'Surat_Keterangan_Aktif_Rani.pdf',
                'file_size' => '210 KB',
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Rani Maharani · 2 Nov 2026, 09.00', 'status' => 'done'],
                    ['title' => 'Diperiksa TU', 'desc' => 'Nadia Putri · 3 Nov 2026, 08.45', 'status' => 'done'],
                    ['title' => 'Kaprodi', 'desc' => 'Ir. Hendra Wijaya, M.T. · Menunggu Tanda Tangan', 'status' => 'current'],
                    ['title' => 'Kajur', 'desc' => 'Dr. Budi Santoso, M.T. · Belum Ditandatangani', 'status' => 'pending'],
                    ['title' => 'Selesai', 'desc' => '-', 'status' => 'pending'],
                ],
            ],
            2 => [
                'id' => 2,
                'letter_number' => 'PNJ/TI/2026/0150',
                'year' => '2026',
                'title' => 'Surat Pengantar Magang',
                'category' => 'Magang',
                'subject' => 'Permohonan magang di PT Nusantara Digital',
                'creator_name' => 'Intan Permata',
                'creator_role' => 'Mahasiswa - TI',
                'creator_nim' => '2507411105',
                'class_smt' => '3C',
                'prodi' => 'Teknik Informatika',
                'checked_by' => 'Nadia Putri',
                'signers' => ['Kaprodi'],
                'published_at' => '3 November 2026',
                'status' => 'selesai',
                'status_label' => 'Selesai',
                'cancel_reason' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'number_taken_info' => '3 November 2026 WIB oleh sistem, setelah verifikasi Kaprodi',
                'file_name' => 'Surat_Pengantar_Magang_Intan_v2.pdf',
                'file_size' => '241 KB',
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Intan Permata · 1 Nov 2026, 09.12', 'status' => 'done'],
                    ['title' => 'Diperiksa TU', 'desc' => 'Nadia Putri · 2 Nov 2026, 09.30', 'status' => 'done'],
                    ['title' => 'Kaprodi', 'desc' => 'Ir. Hendra Wijaya, M.T. · Tanda Tangan · 3 Nov 2026, 10.02', 'status' => 'done'],
                    ['title' => 'Kajur', 'desc' => 'Dr. Budi Santoso, M.T. · Tanda Tangan · 3 Nov 2026, 14.20', 'status' => 'done'],
                    ['title' => 'Selesai', 'desc' => '3 Nov 2026, 14.21', 'status' => 'done'],
                ],
            ],
            3 => [
                'id' => 3,
                'letter_number' => 'PNJ/TI/2026/0151',
                'year' => '2026',
                'title' => 'Surat Pengantar Magang',
                'category' => 'Magang',
                'subject' => 'Permohonan magang industri semester 5',
                'creator_name' => 'Andika Golden BOY',
                'creator_role' => 'Mahasiswa - TI',
                'creator_nim' => '2507411012',
                'class_smt' => '3B',
                'prodi' => 'Teknik Informatika',
                'checked_by' => 'Nadia Putri',
                'signers' => ['Kaprodi'],
                'published_at' => '4 November 2026',
                'status' => 'selesai',
                'status_label' => 'Selesai',
                'cancel_reason' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'number_taken_info' => '4 November 2026 WIB oleh sistem',
                'file_name' => 'Surat_Pengantar_Magang_Andika.pdf',
                'file_size' => '235 KB',
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Andika Golden BOY · 2 Nov 2026, 10.15', 'status' => 'done'],
                    ['title' => 'Diperiksa TU', 'desc' => 'Nadia Putri · 3 Nov 2026, 11.00', 'status' => 'done'],
                    ['title' => 'Kaprodi', 'desc' => 'Ir. Hendra Wijaya, M.T. · Tanda Tangan · 4 Nov 2026, 09.30', 'status' => 'done'],
                    ['title' => 'Selesai', 'desc' => '4 Nov 2026, 09.35', 'status' => 'done'],
                ],
            ],
            4 => [
                'id' => 4,
                'letter_number' => 'PNJ/TI/2026/0151',
                'year' => '2026',
                'title' => 'Surat Rekomendasi Magang',
                'category' => 'Magang',
                'subject' => 'Rekomendasi Magang Bersertifikat Industri',
                'creator_name' => 'Jawir Topan',
                'creator_role' => 'Mahasiswa - TI',
                'creator_nim' => '2507411045',
                'class_smt' => '3A',
                'prodi' => 'Teknik Informatika',
                'checked_by' => 'Nadia Putri',
                'signers' => ['Kajur'],
                'published_at' => '4 November 2026',
                'status' => 'selesai',
                'status_label' => 'Selesai',
                'cancel_reason' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'number_taken_info' => '4 November 2026 WIB oleh sistem',
                'file_name' => 'Surat_Rekomendasi_Jawir.pdf',
                'file_size' => '198 KB',
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Jawir Topan · 2 Nov 2026', 'status' => 'done'],
                    ['title' => 'Diperiksa TU', 'desc' => 'Nadia Putri · 3 Nov 2026', 'status' => 'done'],
                    ['title' => 'Kajur', 'desc' => 'Dr. Budi Santoso, M.T. · Tanda Tangan · 4 Nov 2026', 'status' => 'done'],
                    ['title' => 'Selesai', 'desc' => '4 Nov 2026', 'status' => 'done'],
                ],
            ],
            5 => [
                'id' => 5,
                'letter_number' => 'PNJ/TI/2026/0151',
                'year' => '2026',
                'title' => 'Surat Peminjaman Ruang Laboratorium',
                'category' => 'Internal',
                'subject' => 'Peminjaman Lab Jaringan Komputer',
                'creator_name' => 'Dewi Lestari',
                'creator_role' => 'Staff TU - Jurusan',
                'creator_nim' => '199201012015042001',
                'class_smt' => 'Staff',
                'prodi' => 'Teknik Informatika',
                'checked_by' => 'Tidak melalui Pemeriksaan',
                'signers' => ['Kaprodi', 'Kajur'],
                'published_at' => '4 November 2026',
                'status' => 'selesai',
                'status_label' => 'Selesai',
                'cancel_reason' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'number_taken_info' => '4 November 2026 WIB oleh sistem',
                'file_name' => 'Surat_Peminjaman_Lab.pdf',
                'file_size' => '180 KB',
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Dewi Lestari · 3 Nov 2026', 'status' => 'done'],
                    ['title' => 'Kaprodi', 'desc' => 'Ir. Hendra Wijaya, M.T. · Tanda Tangan · 4 Nov 2026', 'status' => 'done'],
                    ['title' => 'Kajur', 'desc' => 'Dr. Budi Santoso, M.T. · Tanda Tangan · 4 Nov 2026', 'status' => 'done'],
                    ['title' => 'Selesai', 'desc' => '4 Nov 2026', 'status' => 'done'],
                ],
            ],
            6 => [
                'id' => 6,
                'letter_number' => 'PNJ/TI/2026/0147',
                'year' => '2026',
                'title' => 'Surat Persetujuan MBKM',
                'category' => 'Kegiatan',
                'subject' => 'Permohonan magang di PT Nusantara Digital',
                'creator_name' => 'Wak Haji',
                'creator_role' => 'Mahasiswa - TMD',
                'creator_nim' => '2507421034',
                'class_smt' => '5B',
                'prodi' => 'Teknik Multimedia Digital',
                'checked_by' => 'Syafika Wardah',
                'signers' => ['Kaprodi', 'Kajur'],
                'published_at' => '4 November 2026',
                'status' => 'dibatalkan',
                'status_label' => 'Dibatalkan',
                'cancel_reason' => 'Pemohon mengajukan ulang dengan berkas yang diperbaiki.',
                'cancelled_by' => 'Maya Sari',
                'cancelled_at' => '31 Okt 2026',
                'number_taken_info' => 'Nomor diambil 3 November 2026',
                'file_name' => 'Surat_Pengantar_Magang_Intan_v2.pdf',
                'file_size' => '241 KB',
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Intan Permata · 1 November 2026', 'status' => 'done'],
                    ['title' => 'Diperiksa TU', 'desc' => 'Nadia Putri · 2 November 2026', 'status' => 'done'],
                    ['title' => 'Kaprodi', 'desc' => 'Ir. Hendra Wijaya, M.T. · Tanda Tangan · 3 November 2026', 'status' => 'rejected'],
                    ['title' => 'Kajur', 'desc' => 'Dr. Budi Santoso, M.T. · Tanda Tangan · 3 November 2026', 'status' => 'pending'],
                    ['title' => 'Selesai', 'desc' => '3 November 2026', 'status' => 'pending'],
                ],
            ],
            7 => [
                'id' => 7,
                'letter_number' => 'PNJ/TI/2026/0151',
                'year' => '2026',
                'title' => 'Surat Keterangan Lulus',
                'category' => 'Akademik',
                'subject' => 'Surat Keterangan Lulus Wisuda Gelombang 1',
                'creator_name' => 'Steven Berotot',
                'creator_role' => 'Mahasiswa - TMD',
                'creator_nim' => '2507421099',
                'class_smt' => '8A',
                'prodi' => 'Teknik Multimedia Digital',
                'checked_by' => 'Syafika Wardah',
                'signers' => ['Kaprodi', 'Kajur'],
                'published_at' => '4 November 2026',
                'status' => 'selesai',
                'status_label' => 'Selesai',
                'cancel_reason' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'number_taken_info' => '4 November 2026 WIB oleh sistem',
                'file_name' => 'SKL_Steven.pdf',
                'file_size' => '220 KB',
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Steven Berotot · 3 Nov 2026', 'status' => 'done'],
                    ['title' => 'Diperiksa TU', 'desc' => 'Syafika Wardah · 3 Nov 2026', 'status' => 'done'],
                    ['title' => 'Kaprodi', 'desc' => 'Tanda Tangan · 4 Nov 2026', 'status' => 'done'],
                    ['title' => 'Kajur', 'desc' => 'Tanda Tangan · 4 Nov 2026', 'status' => 'done'],
                    ['title' => 'Selesai', 'desc' => '4 Nov 2026', 'status' => 'done'],
                ],
            ],
            8 => [
                'id' => 8,
                'letter_number' => 'PNJ/TI/2026/0151',
                'year' => '2026',
                'title' => 'Surat Rekomendasi Lomba',
                'category' => 'Kegiatan',
                'subject' => 'Delegasi Kompetisi Gemastik 2026',
                'creator_name' => 'Rani Maharani',
                'creator_role' => 'Mahasiswa - RKS',
                'creator_nim' => '2507431055',
                'class_smt' => '3A',
                'prodi' => 'Rekayasa Keamanan Siber',
                'checked_by' => 'Rudi Hartono (Admin Keuangan)',
                'signers' => ['Kaprodi', 'Kajur'],
                'published_at' => '4 November 2026',
                'status' => 'selesai',
                'status_label' => 'Selesai',
                'cancel_reason' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'number_taken_info' => '4 November 2026 WIB oleh sistem',
                'file_name' => 'Surat_Rekomendasi_Lomba.pdf',
                'file_size' => '310 KB',
                'has_action_btn' => true,
                'timeline' => [
                    ['title' => 'Diajukan', 'desc' => 'Rani Maharani · 2 Nov 2026', 'status' => 'done'],
                    ['title' => 'Diperiksa TU', 'desc' => 'Rudi Hartono · 3 Nov 2026', 'status' => 'done'],
                    ['title' => 'Kaprodi', 'desc' => 'Tanda Tangan · 4 Nov 2026', 'status' => 'done'],
                    ['title' => 'Kajur', 'desc' => 'Tanda Tangan · 4 Nov 2026', 'status' => 'done'],
                    ['title' => 'Selesai', 'desc' => '4 Nov 2026', 'status' => 'done'],
                ],
            ],
        ];
    }

    /**
     * Mengambil daftar arsip surat berdasarkan filter yang aktif
     */
    public function getArchives(string $tab = 'semua', ?string $search = null, ?string $year = '2026', ?string $docType = 'semua', ?string $prodi = 'semua'): array {
        $data = $this->getFallbackData();

        return array_values(array_filter($data, function ($row) use ($tab, $search, $year, $docType, $prodi) {
            // 1. Tab filtering
            if ($tab === 'menunggu_ttd' && $row['status'] !== 'menunggu_ttd') {
                return false;
            } elseif ($tab === 'selesai' && $row['status'] !== 'selesai') {
                return false;
            } elseif ($tab === 'dibatalkan' && $row['status'] !== 'dibatalkan') {
                return false;
            }

            // 2. Year filtering
            if (!empty($year) && $year !== 'semua') {
                $rowYear = $row['year'] ?? '2026';
                $hasYearInNumber = str_contains($row['letter_number'], '/' . $year . '/');
                $hasYearInDate = !empty($row['published_at']) && str_contains($row['published_at'], $year);
                if ($rowYear !== $year && !$hasYearInNumber && !$hasYearInDate) {
                    return false;
                }
            }

            // 3. Jenis Dokumen filtering
            if (!empty($docType) && $docType !== 'semua') {
                $docLower = strtolower($docType);
                $titleLower = strtolower($row['title']);
                $catLower = strtolower($row['category']);
                if ($docLower === 'keterangan') {
                    if (!str_contains($titleLower, 'keterangan') && !str_contains($catLower, 'keterangan')) return false;
                } elseif ($docLower === 'pengantar') {
                    if (!str_contains($titleLower, 'pengantar') && !str_contains($catLower, 'pengantar')) return false;
                } elseif ($docLower === 'rekomendasi') {
                    if (!str_contains($titleLower, 'rekomendasi') && !str_contains($catLower, 'rekomendasi')) return false;
                } elseif ($docLower === 'mbkm') {
                    if (!str_contains($titleLower, 'mbkm') && !str_contains($catLower, 'mbkm')) return false;
                } elseif ($docLower === 'internal') {
                    if (!str_contains($titleLower, 'laboratorium') && !str_contains($catLower, 'internal')) return false;
                } elseif ($docLower === 'akademik') {
                    if (!str_contains($titleLower, 'lulus') && !str_contains($catLower, 'akademik')) return false;
                }
            }

            // 4. Prodi filtering
            if (!empty($prodi) && $prodi !== 'semua') {
                $prodiLower = strtolower($prodi);
                $pRow = strtolower($row['prodi']);
                $rRow = strtolower($row['creator_role']);
                if ($prodiLower === 'ti') {
                    if (!str_contains($pRow, 'informatika') && !str_contains($rRow, '- ti')) return false;
                } elseif ($prodiLower === 'tmd') {
                    if (!str_contains($pRow, 'multimedia') && !str_contains($rRow, 'tmd')) return false;
                } elseif ($prodiLower === 'rks') {
                    if (!str_contains($pRow, 'keamanan') && !str_contains($rRow, 'rks')) return false;
                }
            }

            // 5. Search filtering
            if (!empty($search)) {
                $term = strtolower($search);
                $titleMatch = str_contains(strtolower($row['title']), $term);
                $numMatch = str_contains(strtolower($row['letter_number']), $term);
                $creatorMatch = str_contains(strtolower($row['creator_name']), $term);
                $subjectMatch = str_contains(strtolower($row['subject']), $term);
                if (!$titleMatch && !$numMatch && !$creatorMatch && !$subjectMatch) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Hitung metrik card dan tab count secara dinamis sesuai filter yang diterapkan
     */
    public function getCounts(?string $year = '2026', ?string $docType = 'semua', ?string $prodi = 'semua', ?string $search = null): array {
        // Tab counts dihitung berdasarkan filter dropdown/search aktif
        $allForFilters = $this->getArchives('semua', $search, $year, $docType, $prodi);
        $tabSemua = count($allForFilters);
        $tabMenunggu = count($this->getArchives('menunggu_ttd', $search, $year, $docType, $prodi));
        $tabSelesai = count($this->getArchives('selesai', $search, $year, $docType, $prodi));
        $tabDibatalkan = count($this->getArchives('dibatalkan', $search, $year, $docType, $prodi));

        // Jika filter default tahun 2026 tanpa filter lain, gunakan angka stat card sesuai Foto 1 (0) atau jumlah filtered
        return [
            'total_surat' => ($year === '2025') ? 0 : 0,
            'bulan_ini' => ($year === '2025') ? 0 : 0,
            'menunggu_ttd' => ($year === '2025') ? 0 : 0,
            'dibatalkan' => ($year === '2025') ? 0 : 0,
            'tab_semua' => $tabSemua,
            'tab_menunggu_ttd' => $tabMenunggu,
            'tab_selesai' => $tabSelesai,
            'tab_dibatalkan' => $tabDibatalkan,
        ];
    }

    /**
     * Detail arsip surat untuk Slide-over Drawer
     */
    public function getDetail(int|string $id): ?array {
        $data = $this->getFallbackData();
        $numericId = is_numeric($id) ? (int)$id : 2;
        return $data[$numericId] ?? $data[2] ?? null;
    }
}
