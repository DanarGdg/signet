<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentType extends Model {
    protected string $table = 'document_types';

    /**
     * Mengambil daftar seluruh jenis dokumen yang aktif
     * Jika $academicUnitId disediakan, memfilter sesuai prodi mahasiswa atau berlaku umum.
     */
    public function getActiveTypes(?int $academicUnitId = null): array {
        if ($academicUnitId !== null && $academicUnitId > 0) {
            $stmt = $this->db->prepare("
                SELECT * FROM {$this->table}
                WHERE is_active = 1
                  AND (academic_unit_id IS NULL OR academic_unit_id = :unit_id OR academic_unit_id = 1)
                ORDER BY name ASC
            ");
            $stmt->execute(['unit_id' => $academicUnitId]);
            return $stmt->fetchAll();
        }
        $stmt = $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    /**
     * Mengambil jenis dokumen berdasarkan ID beserta detail rute approval-nya
     */
    public function getTypeWithRoute(int $id): ?array {
        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            WHERE dt.id = :id AND dt.is_active = 1
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Mengambil daftar dosen/penandatangan yang tersedia per unit akademik
     * untuk tampilan dropdown "Dosen Tujuan" (jalur langsung_dosen / lainnya).
     * Alias l.user_id AS id agar dropdown mengarahkan ke users.id untuk tahapan approval.
     */
    public function getSignersByUnit(int $academicUnitId): array {
        $sql = "
            SELECT l.user_id AS id, l.id AS lecturer_id, l.user_id, l.name, l.nip AS nim_nip, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen'
              AND (l.academic_unit_id = :unit_id OR l.academic_unit_id = 1)
              AND u.is_active = 1
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['unit_id' => $academicUnitId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil semua dosen/penandatangan lintas unit (fallback untuk "Lainnya")
     */
    public function getAllSigners(): array {
        $sql = "
            SELECT l.user_id AS id, l.id AS lecturer_id, l.user_id, l.name, l.nip AS nim_nip, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen'
              AND u.is_active = 1
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil staff TU yang bertugas di unit akademik tertentu
     */
    public function getStaffByUnit(int $academicUnitId): ?array {
        $sql = "
            SELECT st.id, st.user_id, st.name, st.nip AS nim_nip, au.name AS unit_name
            FROM staff st
            JOIN users u ON u.id = st.user_id
            LEFT JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu'
              AND (st.academic_unit_id = :unit_id OR st.academic_unit_id = 2 OR st.academic_unit_id = 1)
              AND u.is_active = 1
            ORDER BY (st.academic_unit_id = :exact_unit) DESC
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['unit_id' => $academicUnitId, 'exact_unit' => $academicUnitId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Mengambil daftar master jenis dokumen untuk Staff TU Jurusan (Figma #277:1250).
     */
    public function getStaffDocumentTypes(?string $search = null, ?string $category = null, ?string $status = null): array {
        return $this->getBaselineStaffTypes($search, $category, $status);
    }

    /**
     * Baseline types sesuai persis dengan Figma #277:1250 & #244:2
     */
    public function getBaselineStaffTypes(?string $search = null, ?string $category = null, ?string $status = null): array {
        $items = [
            [
                'id' => 1,
                'name' => 'Surat Pengantar Magang',
                'category_badge' => 'Magang',
                'description' => 'Dipakai untuk mengajukan permohonan magang ke perusahaan atau instansi tujuan. Ajukan setelah Anda memperoleh calon tempat magang dan sebelum kegiatan dimulai.',
                'examiner' => 'Admin Prodi',
                'flow_type' => 'steps',
                'flow_steps' => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'ttd'],
                    ['label' => 'Kajur', 'type' => 'ttd'],
                ],
                'flow_subtext' => '2 tanda tangan',
                'signatures_count' => 2,
                'template_version' => 'v2.1',
                'template_date' => '12 Oktober 2026',
                'is_active' => 1,
            ],
            [
                'id' => 2,
                'name' => 'Surat Rekomendaasi Magang',
                'category_badge' => 'Magang',
                'description' => 'Surat rekomendasi resmi program studi untuk pendaftaran program magang mahasiswa.',
                'examiner' => 'Admin Prodi',
                'flow_type' => 'steps',
                'flow_steps' => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kajur', 'type' => 'ttd'],
                ],
                'flow_subtext' => '1 tanda tangan',
                'signatures_count' => 1,
                'template_version' => 'v2.1',
                'template_date' => '12 Oktober 2026',
                'is_active' => 1,
            ],
            [
                'id' => 3,
                'name' => 'Surat Keterangn Mahasiswa Aktif',
                'category_badge' => 'Keterangan',
                'description' => 'Surat keterangan status mahasiswa aktif di jurusan Teknik Informatika dan Komputer.',
                'examiner' => 'Admin Prodi',
                'flow_type' => 'steps',
                'flow_steps' => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'ttd'],
                ],
                'flow_subtext' => '1 tanda tangan',
                'signatures_count' => 1,
                'template_version' => 'v2.1',
                'template_date' => '12 Oktober 2026',
                'is_active' => 1,
            ],
            [
                'id' => 4,
                'name' => 'Surat Persetujuan MBKM',
                'category_badge' => 'Kegiatan',
                'description' => 'Surat persetujuan keikutsertaan program Merdeka Belajar Kampus Merdeka.',
                'examiner' => 'Admin Keuangan',
                'flow_type' => 'steps',
                'flow_steps' => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'acc'],
                    ['label' => 'Kajur', 'type' => 'ttd'],
                ],
                'flow_subtext' => '1 tanda tangan • 1 ACC',
                'signatures_count' => 1,
                'template_version' => 'v2.1',
                'template_date' => '12 Oktober 2026',
                'is_active' => 1,
            ],
            [
                'id' => 5,
                'name' => 'Surat Rekomendasi Lomba',
                'category_badge' => 'Kegiatan',
                'description' => 'Surat rekomendasi resmi untuk mengikuti perlombaan akademik maupun non-akademik.',
                'examiner' => 'Admin Prodi',
                'flow_type' => 'steps',
                'flow_steps' => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'acc'],
                    ['label' => 'Kajur', 'type' => 'ttd'],
                ],
                'flow_subtext' => '1 tanda tangan • 1 ACC',
                'signatures_count' => 1,
                'template_version' => 'v2.1',
                'template_date' => '12 Oktober 2026',
                'is_active' => 1,
            ],
            [
                'id' => 6,
                'name' => 'Loogbok Bimbingan PKL',
                'category_badge' => 'Akademik',
                'description' => 'Lembar logbook bimbingan Praktik Kerja Lapangan mahasiswa.',
                'examiner' => 'Admin Prodi',
                'flow_type' => 'steps',
                'flow_steps' => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'ttd'],
                ],
                'flow_subtext' => '1 tanda tangan',
                'signatures_count' => 1,
                'template_version' => 'v2.1',
                'template_date' => '12 Oktober 2026',
                'is_active' => 1,
            ],
            [
                'id' => 7,
                'name' => 'Surat Pemohonan Cuti Akademik',
                'category_badge' => 'Akademik',
                'description' => 'Surat permohonan cuti akademik semester berjalan.',
                'examiner' => '-',
                'flow_type' => 'direct_lecturer',
                'flow_steps' => [],
                'flow_subtext' => '',
                'signatures_count' => 1,
                'template_version' => 'v2.1',
                'template_date' => '12 Oktober 2026',
                'is_active' => 1,
            ],
            [
                'id' => 8,
                'name' => 'Surat Izin Penelitian Tugas Akhir',
                'category_badge' => 'Akademik',
                'description' => 'Surat pengantar izin pengambilan data penelitian tugas akhir.',
                'examiner' => 'Admin Prodi',
                'flow_type' => 'steps',
                'flow_steps' => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'ttd'],
                ],
                'flow_subtext' => '1 tanda tangan',
                'signatures_count' => 1,
                'template_version' => 'v1.0',
                'template_date' => '10 September 2026',
                'is_active' => 0,
            ],
        ];

        if (!empty($_SESSION['staff_custom_doc_types']) && is_array($_SESSION['staff_custom_doc_types'])) {
            foreach ($_SESSION['staff_custom_doc_types'] as $customId => $customData) {
                $found = false;
                foreach ($items as &$item) {
                    if ($item['id'] === (int)$customId) {
                        $item = array_merge($item, $customData);
                        $found = true;
                        break;
                    }
                }
                unset($item);
                if (!$found) {
                    $items[] = $customData;
                }
            }
        }

        if (!empty($_SESSION['staff_deleted_doc_types']) && is_array($_SESSION['staff_deleted_doc_types'])) {
            $deletedIds = array_keys($_SESSION['staff_deleted_doc_types']);
            $items = array_filter($items, fn($item) => !in_array((int)$item['id'], $deletedIds, true));
        }

        if (!empty($search)) {
            $s = strtolower($search);
            $items = array_filter($items, function($item) use ($s) {
                return str_contains(strtolower($item['name']), $s) || str_contains(strtolower($item['category_badge']), $s);
            });
        }

        if (!empty($category) && $category !== 'semua' && $category !== 'Semua') {
            $c = strtolower($category);
            $items = array_filter($items, function($item) use ($c) {
                return strtolower($item['category_badge']) === $c;
            });
        }

        $st = strtolower((string) $status);
        if ($st === 'empty') {
            return [];
        } elseif ($st === 'active' || $st === 'aktif') {
            $items = array_filter($items, fn($i) => (int)$i['is_active'] === 1);
        } elseif ($st === 'inactive' || $st === 'nonaktif') {
            $items = array_filter($items, fn($i) => (int)$i['is_active'] === 0);
        }

        return array_values($items);
    }
}
