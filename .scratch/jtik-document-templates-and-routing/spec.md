# Spec: Template Dokumen JTIK, Penyelarasan Pejabat Riil PNJ, dan Rute Approval Dinamis

Status: ready-for-agent

## Problem Statement

Pengguna sistem SIGNET (khususnya sivitas akademika Jurusan Teknik Informatika dan Komputer / JTIK) saat ini menghadapi kendala inkonsistensi data antara berkas formulir fisik template surat resmi dan data seeder database (`seeds.sql`):
1. **Inkonsistensi Identitas Pejabat**: Pada berkas template resmi PNJ (`template_pengantar_magang_prodi_*.pdf`), nama dan NIP pejabat penandatangan tertulis menggunakan nama riil pimpinan PNJ (misalnya Ketua Jurusan TIK Dr. Hata Maulana, S.Si., M.T. dan para Kepala Program Studi), sedangkan data seeder database masih menggunakan nama fiktif (`Dr. Siti` dan `Prof. Ahmad`). Hal ini menyebabkan ketidakcocokan antara identitas visual pada dokumen fisik dengan akun penandatangan digital saat login dan verifikasi PIN.
2. **Ketiadaan Berkas Fisik Template PDF**: Dari 6 jenis dokumen resmi di JTIK, hanya 4 program studi (TI, TMD, TMJ, RKS) yang memiliki berkas template PDF pengantar magang di direktori `storage/templates/`. Berkas template untuk Program Studi TKJ (D1), serta template untuk jenis dokumen lain seperti *Surat Keterangan Mahasiswa Aktif* (`SK-AKTIF`), *Surat Rekomendasi Lomba* (`REC-LOMBA`), *Persetujuan MBKM* (`ACC-MBKM`), *Persetujuan Tugas Akhir* (`ACC-TA`), dan *Bebas Perpustakaan Mandiri* (`SBM-01`) belum tersedia secara fisik, sehingga tombol unduh pada antarmuka mahasiswa dialihkan ke teks fallback generik.
3. **Pemutusan Relasi Data Template di Seeder**: Pada tabel `document_templates` di `seeds.sql`, master template untuk Surat Pengantar Magang (ID 1 dan ID 2) terputus dari riwayat versinya (`document_template_versions`), menyebabkan inkonsistensi relasional antartabel.
4. **Inkonsistensi Aksi Alur Persetujuan vs Penanda Dokumen**: Pada master rute persetujuan (`approval_routes`), peran Kaprodi pada Surat Pengantar Magang diset sebagai tindakan `verify` (ACC), padahal pada berkas fisik template tercetak penanda tanda tangan eksplisit `${{ttd_kaprodi}}`. Ketidakkonsistenan ini memicu kebingungan apakah Kaprodi hanya memverifikasi draf atau turut menandatangani surat.
5. **Kebutuhan Penanda Dinamis Multi-Pihak pada Tugas Akhir**: Pada surat *Persetujuan Pembimbing Tugas Akhir* (`ACC-TA`), dokumen memerlukan tiga penanda sekaligus (`${{ttd_saya}}` untuk mahasiswa pemohon, `${{ttd_dosen}}` untuk dosen pembimbing, dan `${{qr_verifikasi}}` untuk validasi keabsahan), namun template dan pemodelan seeder untuk surat ini belum terstandarisasi.
6. **Validasi Scoping Multi-Prodi di Lingkungan JTIK**: Mahasiswa di prodi tertentu (misalnya TI) harus secara presisi mengunduh template magang milik prodinya sendiri dan tidak boleh tercampur dengan template prodi lain (TMD, TMJ, RKS, TKJ), namun tetap dapat mengakses dokumen tingkat jurusan bersama seperti Surat Keterangan Mahasiswa Aktif.

## Solution

Menyelaraskan data seeder `database/seeds.sql`, memutakhirkan master jenis dokumen dan template dokumen, serta menerbitkan berkas fisik PDF resmi di `storage/templates/` dengan rincian:
1. **Penyelarasan Pejabat Riil PNJ di JTIK**: Memperbarui tabel `lecturers`, `users`, dan riwayat jabatan struktural `positions` pada seeder agar mencerminkan pejabat riil JTIK PNJ:
   - Ketua Jurusan TIK: **Dr. Hata Maulana, S.Si., M.T.** (NIP: 197905042006041002)
   - Kaprodi D4 Teknik Informatika: **Bambang Warsuta, S.Kom., M.T.I.** (NIP: 197300781002045008)
   - Kaprodi D4 Teknik Multimedia Digital: **Mira Rosalina, S.Pd., M.T.**
   - Kaprodi D4 Teknik Multimedia dan Jaringan: **Susana Dwi Yulianti, M.Kom.**
   - Kaprodi D4 Rekayasa Keamanan Siber: **Iik Muhamad Malik Matin, S.Kom., M.T.**
   - Kaprodi D1 Teknik Komputer dan Jaringan: **Eko Prasetyo, S.T., M.Kom.**
2. **Penerbitan Berkas Template PDF Fisik Lengkap**:
   - Menghasilkan berkas fisik PDF resmi menggunakan standar kop Kementerian dan Politeknik Negeri Jakarta Kampus UI Depok.
   - Menerbitkan 5 template eksklusif per-prodi untuk *Surat Pengantar Magang* (`TI`, `TMD`, `TMJ`, `RKS`, `TKJ`).
   - Menerbitkan template bersama tingkat Jurusan TIK untuk *Surat Keterangan Mahasiswa Aktif*, *Surat Rekomendasi Lomba*, *Surat Persetujuan MBKM*, *Persetujuan Tugas Akhir*, dan *Surat Bebas Perpustakaan Mandiri*.
3. **Penerapan Penanda (*Placeholders*) Dinamis Berbasis Kebutuhan Surat**:
   - **`SP-MAGANG`**: Menggunakan 4 penanda: `${{nomor_surat}}`, `${{ttd_kaprodi}}`, `${{ttd_kajur}}`, dan `${{qr_verifikasi}}`.
   - **`ACC-MBKM`**: Menggunakan 3 penanda: `${{nomor_surat}}`, `${{ttd_kaprodi}}`, dan `${{qr_verifikasi}}` (tanpa tanda tangan Kajur).
   - **`SK-AKTIF` & `REC-LOMBA`**: Menggunakan 3 penanda: `${{nomor_surat}}`, `${{ttd_kajur}}`, dan `${{qr_verifikasi}}` (tanpa tanda tangan Kaprodi).
   - **`ACC-TA`**: Menggunakan 3 penanda: `${{ttd_saya}}` (mahasiswa), `${{ttd_dosen}}` (dosen pembimbing), dan `${{qr_verifikasi}}`.
   - **`SBM-01`**: Menggunakan 2 penanda: `${{ttd_saya}}` (mahasiswa mandiri) dan `${{qr_verifikasi}}`.
4. **Penyelarasan Rute Persetujuan Default (`approval_routes`)**:
   - Mengubah langkah Kaprodi pada `SP-MAGANG` menjadi `action_type = 'sign'` dan `role_type = 'penandatangan'`.
   - Menetapkan alur tunggal penandatanganan Kaprodi pada `ACC-MBKM`.
   - Menetapkan alur tunggal penandatanganan Kajur pada `SK-AKTIF` dan `REC-LOMBA`.
   - Menetapkan alur langsung Dosen Pembimbing pada `ACC-TA`.
5. **Struktur Master Template Dokumen Berhirarki**:
   - Template spesifik prodi diikat pada `academic_unit_id` prodi terkait (`id: 2 s.d. 6`).
   - Template bersama jurusan diikat pada `academic_unit_id = 1` (JTIK), sehingga secara otomatis diwariskan ke seluruh prodi di bawah JTIK.

## User Stories

1. As a Mahasiswa D4 Teknik Informatika, I want to download the official Internship Introduction letter template specific to Prodi TI, so that my internship application displays my study program name and Kaprodi identity accurately.
2. As a Mahasiswa D4 Teknik Multimedia Digital, I want to download the Internship Introduction letter template specific to Prodi TMD, so that the letter addresses Kaprodi Mira Rosalina, S.Pd., M.T. without manual editing.
3. As a Mahasiswa D4 Teknik Multimedia dan Jaringan, I want to download the Internship Introduction letter template specific to Prodi TMJ, so that the letter addresses Kaprodi Susana Dwi Yulianti, M.Kom.
4. As a Mahasiswa D4 Rekayasa Keamanan Siber, I want to download the Internship Introduction letter template specific to Prodi RKS, so that the letter addresses Kaprodi Iik Muhamad Malik Matin, S.Kom., M.T.
5. As a Mahasiswa D1 Teknik Komputer dan Jaringan, I want to download the Internship Introduction letter template specific to Prodi TKJ, so that students of D1 TKJ have an authentic template file rather than fallback text.
6. As a Mahasiswa in any JTIK study program, I want to access shared department-level templates such as Surat Keterangan Mahasiswa Aktif and Surat Rekomendasi Lomba, so that I don't need program-specific duplicates for generic department letters.
7. As a Mahasiswa preparing a final project, I want to download the Thesis Approval Sheet template containing placeholders for my own signature, my advisor's signature, and verification QR, so that both my endorsement and my advisor's signoff fit on the formal certificate page.
8. As a Mahasiswa applying for graduation clearance, I want to download the Library Clearance statement template with self-signature markers, so that I can endorse it myself without administrative routing bottlenecks.
9. As a Staff TU Jurusan TIK, I want the default approval routes in the system to match the exact placeholder markers printed on official document templates, so that review verification does not trigger marker mismatch warnings.
10. As a Staff TU Jurusan TIK, I want the system to warn me if I customize an approval route by adding a signer step (such as Kajur) whose placeholder marker is missing from the student's uploaded draft, so that I can return the document for revision before proceeding.
11. As a Dosen Kaprodi D4 Teknik Informatika (Bambang Warsuta), I want to log in to SIGNET with my authentic PNJ identity, so that my digital signature stamp matches the printed Kaprodi name on students' internship documents.
12. As a Dosen Ketua Jurusan TIK (Dr. Hata Maulana), I want to review and digitally sign department-level academic letters and internship letters using my 6-digit PIN, so that official documents bear an authentic signature and atomic letter number.
13. As a Dosen Pembimbing Tugas Akhir, I want to receive thesis endorsement requests directly from my advisee students, so that I can sign at the designated advisor marker position without intermediate administrative interference.
14. As a QA Engineer, I want the database seeder to populate all 6 JTIK document types, 10 active template records, and corresponding version histories, so that end-to-end multi-prodi test suites execute reliably.
15. As a Developer, I want all physical PDF template files to reside in the designated storage location with standard PNJ letterheads, so that the PDF stamping engine locates marker coordinates deterministically.

## Implementation Decisions

### 1. Profil Pejabat Riil PNJ di `seeds.sql`
Memperbarui baris tabel `lecturers`, `users`, dan `positions` untuk lingkungan JTIK (Unit ID 1 s.d. 6):
- **User 4 / Lecturer 2 (Kajur JTIK)**: Nama diubah menjadi `Dr. Hata Maulana, S.Si., M.T.`, NIP `197905042006041002`, posisi `Ketua Jurusan Teknik Informatika dan Komputer`.
- **User 3 / Lecturer 1 (Kaprodi TI)**: Nama diubah menjadi `Bambang Warsuta, S.Kom., M.T.I.`, NIP `197300781002045008`, posisi `Kepala Program Studi Teknik Informatika`.
- **User 2003 / Lecturer 2003 (Kaprodi TMD)**: Nama diubah menjadi `Mira Rosalina, S.Pd., M.T.`, NIP `197300781002045008`, posisi `Kepala Program Studi Teknik Multimedia Digital`.
- **User 2004 / Lecturer 2004 (Kaprodi TMJ)**: Nama diubah menjadi `Susana Dwi Yulianti, M.Kom.`, NIP `197300781002045008`, posisi `Kepala Program Studi Teknik Multimedia dan Jaringan`.
- **User 2005 / Lecturer 2005 (Kaprodi RKS)**: Nama diubah menjadi `Iik Muhamad Malik Matin, S.Kom., M.T.`, NIP `197300781002045008`, posisi `Kepala Program Studi Rekayasa Keamanan Siber`.
- **User 2006 / Lecturer 2006 (Kaprodi TKJ)**: Nama diubah menjadi `Eko Prasetyo, S.T., M.Kom.`, NIP `198304042008041006`, posisi `Kepala Program Studi Teknik Komputer dan Jaringan`.

### 2. Konfigurasi Master Jenis Dokumen (`document_types`)
Seluruh 6 jenis dokumen dikunci dalam lingkup Jurusan TIK (`academic_unit_id = 1`):
- `SK-AKTIF` (`id: 1`): Kategori `pejabat`, lingkup pemeriksaan `jurusan`, wajib nomor surat.
- `SP-MAGANG` (`id: 2`): Kategori `pejabat`, lingkup pemeriksaan `jurusan`, wajib nomor surat.
- `ACC-MBKM` (`id: 3`): Kategori `pejabat`, lingkup pemeriksaan `prodi`, wajib nomor surat.
- `ACC-TA` (`id: 4`): Kategori `langsung_dosen`, lingkup pemeriksaan `dosen`, tanpa nomor surat.
- `SBM-01` (`id: 5`): Kategori `tanda_tangan_mandiri`, lingkup pemeriksaan `jurusan`, tanpa nomor surat.
- `REC-LOMBA` (`id: 6`): Kategori `pejabat`, lingkup pemeriksaan `jurusan`, wajib nomor surat.

### 3. Matriks Master Template Dokumen (`document_templates` & Versi)
Membuat 10 rekaman master template aktif di tabel `document_templates` beserta versinya di `document_template_versions`:
1. `SP-MAGANG` Prodi TI (`unit_id: 2`): `template_pengantar_magang_prodi_TI.pdf` (Versi 1.0)
2. `SP-MAGANG` Prodi TMD (`unit_id: 3`): `template_pengantar_magang_prodi_TMD.pdf` (Versi 1.0)
3. `SP-MAGANG` Prodi TMJ (`unit_id: 4`): `template_pengantar_magang_prodi_TMJ.pdf` (Versi 1.0)
4. `SP-MAGANG` Prodi RKS (`unit_id: 5`): `template_pengantar_magang_prodi_RKS.pdf` (Versi 1.0)
5. `SP-MAGANG` Prodi TKJ (`unit_id: 6`): `template_pengantar_magang_prodi_TKJ.pdf` (Versi 1.0)
6. `SK-AKTIF` JTIK Bersama (`unit_id: 1`): `template_surat_aktif_jtik.pdf` (Versi 1.0)
7. `REC-LOMBA` JTIK Bersama (`unit_id: 1`): `template_rekomendasi_lomba_jtik.pdf` (Versi 1.0)
8. `ACC-MBKM` JTIK Bersama (`unit_id: 1`): `template_persetujuan_mbkm_jtik.pdf` (Versi 1.0)
9. `ACC-TA` JTIK Bersama (`unit_id: 1`): `template_persetujuan_ta_jtik.pdf` (Versi 1.0)
10. `SBM-01` JTIK Bersama (`unit_id: 1`): `template_bebas_pustaka_mandiri.pdf` (Versi 1.0)

### 4. Penataan Rute Persetujuan Default (`approval_routes`)
- `SP-MAGANG` (`type_id: 2`):
  - Step 1: `staff_tu` (Pemeriksaan Awal, `verify`)
  - Step 2: `penandatangan` (Kaprodi, `sign`, user 3)
  - Step 3: `penandatangan` (Kajur, `sign`, user 4)
- `SK-AKTIF` (`type_id: 1`):
  - Step 1: `staff_tu` (Pemeriksaan Awal, `verify`)
  - Step 2: `penandatangan` (Kajur, `sign`, user 4)
- `REC-LOMBA` (`type_id: 6`):
  - Step 1: `staff_tu` (Pemeriksaan Awal, `verify`)
  - Step 2: `penandatangan` (Kajur, `sign`, user 4)
- `ACC-MBKM` (`type_id: 3`):
  - Step 1: `staff_tu` (Pemeriksaan Awal, `verify`)
  - Step 2: `penandatangan` (Kaprodi, `sign`, user 3)
- `ACC-TA` (`type_id: 4`):
  - Step 1: `penandatangan` (Dosen Pembimbing, `sign`, dinamis sesuai dosen pilihan mahasiswa)

### 5. Tata Kelola Penanda (*Placeholders*) Fisik PDF
Setiap berkas PDF template digenerate dengan penanda sistem baku:
- Kop Surat seragam: *Kementerian Pendidikan Tinggi, Sains, dan Teknologi - Politeknik Negeri Jakarta Kampus UI Depok*.
- Blok Tanda Tangan:
  - Dua Penandatangan Berdampingan (Kaprodi kiri, Kajur kanan) pada `SP-MAGANG`.
  - Satu Penandatangan Utama (Kajur kanan) pada `SK-AKTIF` dan `REC-LOMBA`.
  - Satu Penandatangan Utama (Kaprodi kanan) pada `ACC-MBKM`.
  - Tiga Blok Pengesahan (Mahasiswa kiri, Dosen Pembimbing kanan, QR tengah) pada `ACC-TA`.
  - Tanda Tangan Mandiri (Mahasiswa kanan, QR kiri) pada `SBM-01`.

### 6. Kebijakan Sistem saat Terjadi Perubahan Rute Transaksional
Jika Staff TU menambahkan langkah penandatangan yang penandanya tidak tercetak pada draf dokumen:
1. Antarmuka Staff TU mendeteksi ketiadaan penanda dan menampilkan peringatan ketidakcocokan penanda.
2. Prosedur administratif mengarahkan Staff TU untuk menandai dokumen sebagai `revision_needed` agar mahasiswa memperbarui draf dengan kolom tanda tangan tambahan.
3. Sebagai pengaman teknis (*fail-safe*), jika dokumen tetap diloloskan, mesin stempel PDF akan mengalihkan penempatan stempel tanda tangan ke area footer halaman terakhir (*corner fallback*) tanpa merusak dokumen atau menghentikan alur sistem.

## Testing Decisions

### Karakteristik Pengujian yang Baik
Pengujian harus memverifikasi perilaku eksternal sistem yang dapat diamati pengguna: ketersediaan template di antarmuka mahasiswa berdasarkan prodi, ketepatan nama pejabat riil pada dokumen hasil unduhan, dan keberhasilan pembubuhan stempel tanda tangan digital pada posisi penanda yang tepat.

### Seams Pengujian
1. **Seam Visibilitas Template Dokumen Mahasiswa (`DocumentTemplate::getTemplatesForUser`)**:
   - Memastikan Mahasiswa TI (`unit_id: 2`) melihat template `SP-MAGANG` versi TI, dan TIDAK melihat template `SP-MAGANG` versi TMD/TMJ/RKS/TKJ.
   - Memastikan Mahasiswa TI melihat template bersama JTIK (`SK-AKTIF`, `REC-LOMBA`, `ACC-MBKM`, `ACC-TA`, `SBM-01`).
   - Memastikan Mahasiswa TMD (`unit_id: 3`) melihat template `SP-MAGANG` versi TMD, bukan TI.
2. **Seam Kelengkapan Berkas Fisik & Deteksi Penanda (`FileUpload::extractMarkers`)**:
   - Memastikan seluruh 10 berkas fisik template PDF tersedia di `storage/templates/` dan dapat dibaca.
   - Memastikan berkas `ACC-TA` mengekstraksi tiga penanda: `{{ttd_saya}}`, `{{ttd_dosen}}`, dan `{{qr_verifikasi}}`.
   - Memastikan berkas `SP-MAGANG` mengekstraksi `{{nomor_surat}}`, `{{ttd_kaprodi}}`, `{{ttd_kajur}}`, dan `{{qr_verifikasi}}`.
3. **Seam Konsistensi Profil Dosen PNJ & Rute Persetujuan**:
   - Memastikan data dosen JTIK di database memuat Dr. Hata Maulana (Kajur) dan Bambang Warsuta (Kaprodi TI).
   - Memastikan rute `SP-MAGANG` mendefinisikan Kaprodi dan Kajur sebagai `sign`.
4. **Prior Art Pengujian**:
   - Pola uji mandiri pada `tests/Unit/FileUploadTest.php` dan `tests/Unit/DocumentWorkflowTest.php`.

## Out of Scope

1. Mengubah kode logika PHP aplikasi (`app/Models/DocumentTemplate.php`, kontroler, dll.) sebelum ada persetujuan/izin eksplisit dari pengguna.
2. Pembuatan template berkas fisik atau modifikasi jenis dokumen untuk jurusan di luar JTIK.
3. Pembuatan tiket issue task individu (pembuatan tiket baru dilakukan pada tahapan berikutnya setelah spesifikasi ini disahkan).

## Further Notes

Dokumen ini disusun melalui sesi wawancara mendalam `/grill-with-docs` untuk menyelaraskan kebutuhan riil persuratan Politeknik Negeri Jakarta pada sistem SIGNET. Spesifikasi ini menjadi acuan tunggal sebelum pembuatan berkas fisik PDF dan pembaruan seeder dijalankan.
