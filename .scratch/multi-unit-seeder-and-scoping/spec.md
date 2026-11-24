# Spec: Complete Multi-Unit Database Seeder and Department Scoping Isolation

Status: ready-for-agent

## Problem Statement

Pengembang dan penguji sistem SIGNET saat ini tidak dapat melakukan pengujian sistem secara menyeluruh dan realistis untuk unit-unit di luar Jurusan Teknik Informatika dan Komputer (JTIK). Pada seeder eksisting (`seeds.sql`):
1. Seluruh 6 master jenis dokumen dikunci pada `academic_unit_id = 1` (JTIK), menyebabkan mahasiswa dari 6 jurusan lain (Teknik Mesin, Teknik Sipil, Teknik Elektro, Akuntansi, Administrasi Niaga, Teknik Grafika dan Penerbitan) dan 28 program studi terkait mendapati daftar pengajuan dokumen kosong.
2. Seluruh jabatan struktural pimpinan (`positions`) untuk seluruh jurusan dan program studi secara tidak realistis dialokasikan kepada 4 dosen TIK, sehingga pengesahan surat di jurusan lain ditandatangani oleh pejabat yang salah.
3. Hanya terdapat 5 akun Staff TU yang semuanya berada di lingkungan TIK, sehingga antrean pemeriksaan awal (`checking_staff`) untuk jurusan dan program studi lain tidak dapat diuji.
4. Mahasiswa dan dosen biasa hanya tersedia di Prodi Teknik Informatika, menyebabkan ketiadaan subjek pemohon dan verifikator di unit lain.
5. Pada antarmuka pengajuan langsung ke dosen, sistem masih memanggil daftar dosen global lintas institusi, sehingga batasan kewenangan persuratan lokal jurusan terlanggar.

Kondisi ini menghambat validasi menyeluruh atas fitur isolasi antrean TU, alur persetujuan pejabat berjenjang (Kaprodi dan Kajur) spesifik unit, serta hak akses civitas akademika antarjurusan.

## Solution

Menyusun data seeder yang komprehensif, terstruktur, dan idempoten pada `seeds.sql` yang mencakup seluruh 7 Jurusan dan 33 Program Studi, sekaligus menyelaraskan batasan visibilitas dokumen dan dosen:
1. **Staff TU Lengkap**: Menghasilkan 40 akun Staff TU aktif (7 Staff TU Jurusan dan 33 Staff TU Program Studi) yang masing-masing ditautkan secara presisi ke unit akademiknya dan `academic_units.admin_user_id`.
2. **Pejabat Struktural & Dosen Realistis**: Menyediakan 1 Dosen Kajur definitif, 1 Dosen Sekjur definitif, 1 Dosen Kaprodi definitif untuk setiap prodi, dan 1–2 Dosen Pengajar biasa di setiap jurusan, lengkap dengan kredensial penandatanganan (PIN dan spesimen tanda tangan) aktif.
3. **Cakupan Mahasiswa Menyeluruh**: Menyediakan 1–2 mahasiswa aktif untuk seluruh 33 program studi dengan penomoran identitas teratur.
4. **Master Dokumen Institusional Global**: Mengubah jenis dokumen institusi standar menjadi bersifat global (`academic_unit_id = NULL`) sehingga dapat diakses oleh mahasiswa di seluruh 7 jurusan dengan tetap mempertahankan perutean pemeriksaan ke Staff TU dan pejabat unit asal mahasiswa.
5. **Isolasi Pemilihan Dosen**: Memastikan pemanggilan kandidat penandatangan/verifikator langsung dibatasi hanya pada lingkup jurusan dan prodi asal pemohon.
6. **Preservasi Data & Penambahan Transaksi Sampel**: Mempertahankan 17 dokumen transaksi TIK yang ada, serta menambahkan transaksi sampel representatif di jurusan lain untuk membuktikan pemisahan antrean.

## User Stories

1. As a Mahasiswa Teknik Mesin, I want to view active institutional document types such as Surat Keterangan Mahasiswa Aktif, so that I can apply for official academic documents through the portal.
2. As a Mahasiswa Teknik Mesin, I want to see only lecturers from Jurusan Teknik Mesin when selecting a direct supervisor for document approval, so that my request is not mistakenly submitted to lecturers from other departments.
3. As a Mahasiswa Teknik Elektro, I want to submit a formal letter request to my department, so that the document is routed directly to the Staff TU of Teknik Elektro.
4. As a Mahasiswa Akuntansi, I want to sign my document with my personal PIN and signature, so that my self-signed request can be completed without administrative barriers.
5. As a Staff TU Program Studi D3 Teknik Mesin, I want to access my review queue and see only initial draft submissions from students in my study program, so that my administrative review scope remains clean and focused.
6. As a Staff TU Jurusan Teknik Mesin, I want to access department-level submissions across all engineering mechanical programs, so that I can verify and forward requests that require department head review.
7. As a Staff TU Jurusan Teknik Sipil, I want to ensure that no documents originating from Jurusan TIK appear in my checking queue, so that student privacy and departmental isolation are strictly maintained.
8. As a Staff TU Program Studi, I want to receive and manage lecturer official travel ticket requests from lecturers within my home department, so that department activities are properly processed.
9. As a Dosen Kaprodi Teknik Perancangan Jalan dan Jembatan, I want to log in using my academic credentials, so that I can inspect and approve verification steps specifically queued for my study program.
10. As a Dosen Kajur Teknik Elektro, I want to sign documents escalated to the department head level using my visual signature and 6-digit PIN, so that official letters are legally finalized with an atomic letter number.
11. As a Dosen Pengajar Jurusan Administrasi Niaga, I want to receive direct academic approval requests from my advisee students, so that I can approve their thesis progress or academic consultation drafts.
12. As a Master Admin, I want all academic units across the institution to have assigned staff administrators and active structural leaders, so that institutional management dashboards display complete organizational status.
13. As a QA Engineer, I want deterministic credentials and predictable user identities for all 7 departments and 33 study programs, so that automated and manual regression tests can authenticate as any role without guesswork.
14. As a QA Engineer, I want the seeder execution to be completely idempotent via update-on-duplicate handling, so that refreshing database state does not corrupt primary keys or foreign key references.
15. As a Developer, I want existing transaction history and audit logs in TIK to remain intact after seeding, so that existing integration test suites continue to pass without regression.

## Implementation Decisions

### 1. Skema Alokasi Penomoran ID Deterministik
Untuk menghindari tabrakan dengan data ID inti eksisting (`1..10`, `101..103`, `900..922`) dan memudahkan pengujian, seluruh entitas baru mengadopsi skema penomoran berbasis `academic_units.id` (`unit_id`):
- **Staff TU**: `users.id` dan `staff.id` menggunakan format `1000 + unit_id` (contoh: ID `1001` untuk Staff TU JTIK, ID `1101` untuk Staff TU JTM, ID `1201` untuk Staff TU D3-TM). Email terstandarisasi: `tu.<kode_unit_lowercase>@politeknik.ac.id`.
- **Dosen Pejabat Struktural (Kajur, Sekjur, Kaprodi)**: `users.id` dan `lecturers.id` menggunakan format `2000 + unit_id`. Email: `dosen.<kode_unit_lowercase>@politeknik.ac.id`.
- **Dosen Pengajar Biasa / Verifikator Sekunder**: `users.id` dan `lecturers.id` menggunakan format `2500 + unit_id`.
- **Mahasiswa**: `users.id` dan `students.id` menggunakan format `4000 + unit_id` (Mahasiswa 1) dan `5000 + unit_id` (Mahasiswa 2). Rentang `4000/5000` dialokasikan secara presisi untuk mencegah tabrakan ID dengan rentang `3000 + unit_id` yang digunakan oleh `positions.id` (Kaprodi). Email: `mhs.<kode_unit_lowercase>@politeknik.ac.id` (Mahasiswa 1) dan `mhs2.<kode_unit_lowercase>@politeknik.ac.id` (Mahasiswa 2). NIM disusun dari tahun angkatan dan kode unit: `2024` + 4 digit padded `unit_id` + urutan (`01`/`02`).
- **Kata Sandi & PIN Global**: Seluruh akun menggunakan password terenkripsi Bcrypt untuk `password123`. Seluruh dosen dan mahasiswa memiliki entri di tabel kredensial tanda tangan dengan PIN terenkripsi `123456` dan referensi spesimen tanda tangan visual default.

### 2. Penetapan Struktur Pejabat Struktural (`positions`)
Setiap jurusan memiliki data struktural definitif:
- `Kajur`: Tepat 1 record per unit jurusan (`positions.academic_unit_id = jurusan_id`, `status = 'definitif'`, `name = 'Kajur'`) yang terhubung ke dosen jurusan tersebut.
- `Sekretaris Jurusan`: Tepat 1 record per unit jurusan (`name = 'Sekretaris Jurusan'`).
- `Kaprodi`: Tepat 1 record per unit program studi (`positions.academic_unit_id = prodi_id`, `status = 'definitif'`, `name = 'Kaprodi'`) yang terhubung ke dosen prodi/jurusan terkait.
- Afiliasi dosen pada tabel pemetaan multi-unit ditautkan secara primer (`is_primary = 1`) ke unit akademik induk masing-masing.

### 3. Pemetaan Administrator Unit Akademik (`academic_units.admin_user_id`)
Setiap unit akademik dari 40 unit (7 jurusan + 33 prodi) diperbarui kolom `admin_user_id`-nya merujuk langsung ke akun Staff TU unit bersangkutan (`1000 + unit_id`), serta profil `staff.service_category` diselaraskan (`'Admin Jurusan'` untuk unit bertipe `jurusan` dan `'Admin Prodi'` untuk unit bertipe `prodi`).

### 4. Generalisasi Master Jenis Dokumen (`document_types`)
- Jenis dokumen resmi institusional (`SK-AKTIF` dan `SP-MAGANG`) diatur dengan `academic_unit_id = NULL`. Hal ini memungkinkan kueri visibilitas mahasiswa di seluruh 33 prodi mendeteksi jenis dokumen tersebut tanpa batasan unit.
- Aturan pemeriksaan awal (`review_scope = 'jurusan'` atau `'prodi'`) tetap dipertahankan. Saat dokumen dibuat, mesin alur dokumen secara otomatis mengevaluasi unit pemohon dan merutekan dokumen ke Staff TU dan Pejabat unit pemohon tersebut, bukan ke TIK.

### 5. Penyelarasan Pengambilan Kandidat Penandatangan pada Kontroler
Pada modul pengajuan mahasiswa, pengambilan daftar kandidat dosen penandatangan mandiri / langsung harus memanggil metode pembatasan unit akademik pemohon (`getSignersByUnit(applicantUnitId)`) dan tidak lagi menggunakan metode lintas institusi (`getAllSigners()`). Dengan demikian, mahasiswa hanya dapat memilih dosen yang berada dalam jurusan yang sama atau program studi terkait.

### 6. Preservasi Dokumen Transaksional & Penambahan Sampel Multi-Jurusan
- 17 Dokumen transaksi TIK eksisting (`PGJ-2026-0142` s.d. `PGJ-2026-0101`), seluruh tahapan persetujuan, dan log audit dipertahankan 100%.
- Menambahkan 4 transaksi dokumen pengujian baru yang mewakili jurusan lain:
  - Dokumen dari Mahasiswa Teknik Mesin berstatus `checking_staff` (hanya tampil di meja Staff TU JTM).
  - Dokumen dari Mahasiswa Teknik Mesin berstatus `in_verification` (sedang di meja Kaprodi Mesin).
  - Dokumen dari Mahasiswa Teknik Elektro berstatus `waiting_signature` (sedang di meja Kajur Elektro).
  - Dokumen dari Mahasiswa Akuntansi berstatus `signed` dengan nomor surat resmi teralokasi di unit Akuntansi.
- Menambahkan 2 tiket permintaan dosen baru di Jurusan Teknik Mesin dan Jurusan Akuntansi.

## Testing Decisions

### Karakteristik Pengujian yang Baik
Pengujian harus memverifikasi perilaku eksternal sistem (isolasi data antarunit, ketersediaan akun, kelengkapan alur otorisasi, dan validitas kueri visibilitas) tanpa bergantung pada detail implementasi internal atau ID acak.

### Seams Pengujian
1. **Seam Ketersediaan Akun & Struktur Organisasi**:
   - Memastikan terdapat 40 akun Staff TU aktif yang memetakan seluruh 7 jurusan dan 33 prodi tanpa ada unit yang tertinggal (`admin_user_id IS NOT NULL`).
   - Memastikan seluruh 7 Kajur dan 33 Kaprodi terisi oleh dosen dari unit yang sesuai (tidak ada pejabat Mesin yang berasal dari Dosen TIK).
   - Memastikan seluruh dosen memiliki kredensial tanda tangan dan PIN aktif.
2. **Seam Isolasi Dokumen & Antrean**:
   - Memastikan kueri antrean Staff TU Jurusan Mesin menghasilkan dokumen pengajuan milik mahasiswa Mesin dan menghasilkan 0 dokumen dari Jurusan TIK.
   - Memastikan kueri dosen tujuan untuk mahasiswa TI hanya mengembalikan dosen di lingkungan TIK, dan kueri untuk mahasiswa Mesin hanya mengembalikan dosen di lingkungan Mesin.
3. **Prior Art Pengujian**:
   - Mengikuti pola pengujian mandiri yang ada di repositori (`tests/Unit/PermintaanDosenSeederTest.php` dan `tests/Unit/DocumentWorkflowTest.php`).

## Out of Scope

1. Menjalankan perintah terminal atau eksekusi otomatis ke server basis data aktif selama fase ini.
2. Mengubah skema tabel fisik database (`schema.sql`); seluruh perubahan murni berada pada data seeder (`seeds.sql`), konfigurasi relasi data, dan penyesuaian pemanggilan metode pada kontroler.
3. Pembuatan template berkas PDF fisik baru di storage untuk 33 prodi; dokumen dummy menggunakan referensi berkas template yang sudah ada di direktori aset.

## Further Notes

- Kredensial seluruh akun uji dicatat dengan format seragam agar dokumentasi panduan pengujian (`TESTING_GUIDE.md`) dapat diperbarui dengan ringkas dan mudah dibaca oleh tim penguji.
- Seluruh query seeder menggunakan klausa `ON DUPLICATE KEY UPDATE` atau `INSERT IGNORE` untuk menjamin idempotensi tinggi jika script dieksekusi berulang kali.
