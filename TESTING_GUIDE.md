# Panduan & Referensi Akun Testing SIGNET (Sementara)

> **Catatan:** Ini adalah dokumen sementara di `.scratch/` untuk keperluan QA/testing lokal menggunakan [database/seeds.sql](file:///d:/Mata%20Kuliah%20Semester%203/signet/database/seeds.sql) dan [database/seeds_testing.sql](file:///d:/Mata%20Kuliah%20Semester%203/signet/database/seeds_testing.sql). Hapus file ini apabila testing sudah selesai dan tidak diperlukan lagi.

---

## 1. Kredensial Umum Semua Akun Uji

| Kredensial | Nilai | Keterangan |
| :--- | :--- | :--- |
| **Password Login (Semua Role)** | `password123` | Berlaku untuk seluruh akun pada `seeds.sql` & `seeds_testing.sql` |
| **PIN Keamanan TTD / ACC (6 Digit)** | `123456` | Berlaku untuk User ID `1`–`10` dan `101`–`103` setelah impor `seeds_testing.sql` |
| **Database Target (`.env` / `config/database.php`)** | PostgreSQL `signet_db` (`127.0.0.1:5432`, user `postgres`) | Pastikan layanan PostgreSQL aktif & ekstensi `pdo_pgsql` / `pgsql` aktif |

### Perintah Impor / Reset Data Testing

Gunakan `psql` atau skrip seeder PHP bawaan (`bin/run-seeder.php`) dengan urutan wajib: **`schema.sql` → `plpgsql.sql` → `seeds.sql` → `seeds_testing.sql`**.

```powershell
# Opsi 1 (Direkomendasikan) — Reset bersih otomatis via PHP seeder:
php bin/run-seeder.php --fresh --with-testing

# Opsi 2 — Manual melalui psql CLI:
psql -U postgres -h 127.0.0.1 -p 5432 -d signet_db -f database/schema.sql
psql -U postgres -h 127.0.0.1 -p 5432 -d signet_db -f database/plpgsql.sql
psql -U postgres -h 127.0.0.1 -p 5432 -d signet_db -f database/seeds.sql
psql -U postgres -h 127.0.0.1 -p 5432 -d signet_db -f database/seeds_testing.sql
```

### Runner Pengujian Otomatis

```powershell
php bin/run-all-unit-tests.php
php bin/test-workflow.php
php bin/test-master-admin-routing.php
php bin/test-dynamic-views.php
php bin/smoke-test.php
```

> **Sifat Idempoten:** Mengimpor ulang `database/seeds_testing.sql` hanya membersihkan dan mengisi ulang data ber-ID `>= 5000` atau berkode `TEST-%`, sehingga data dasar dari `seeds.sql` (`ID 1..17`) tetap utuh.

---

## 2. Daftar Lengkap Akun Uji

### A. Role Dosen (Pejabat Struktural & Dosen Biasa)

| User ID | Nama Lengkap | Email Login | Jabatan / Unit Akademik | Jabatan Struktural (`positions`) | Fokus Skenario Testing |
| :---: | :--- | :--- | :--- | :--- | :--- |
| **3** | `Bambang Warsuta, S.Kom., M.T.I.` | `verifikator@politeknik.ac.id` | Kepala Program Studi Teknik Informatika (Unit `2` / TI) | **Kaprodi TI** (`pos 3002`) | TTD 8 dok (6 SP-Magang + 2 Lomba -> pagination `> 4` baris & TTD Massal), ACC 7 dok (+ base seed), Dari Mahasiswa 4 dok (`5025, 5026, 5039, 5040`) |
| **4** | `Dr. Hata Maulana, S.Si., M.T.` | `dosen@politeknik.ac.id` | Ketua Jurusan TIK (Unit `1` / JTIK) | **Kajur JTIK** (`pos 1001`) | TTD 7 dok (5 SK-Aktif + 2 MBKM -> pagination `> 4` baris & TTD Massal), ACC 2 dok, Dari Mahasiswa 4 dok (`5027, 5028, 5041, 5042`) |
| **5** | `Dr. Budi Santoso, M.T.` | `budi.santoso@politeknik.ac.id` | Dosen Penguji / Pembimbing (Unit `1` / JTIK) | *Tidak ada jabatan Kaprodi/Kajur di Unit `1`* | **Dari Mahasiswa** 4 dok (`TEST-DSN-5029..5031, 5043`), uji dropdown jabatan akun dosen biasa |
| **6** | `Ir. Hendra Wijaya, M.T.` | `hendra.wijaya@politeknik.ac.id` | Sekretaris Jurusan (Unit `1` / JTIK) | Sekretaris Jurusan (`pos 2001` tercatat di `lect 3` pada base seed, profil `lect 4`) | Akun dosen tambahan (`PIN 123456` aktif) |
| **7** | `Dr. Rina Kartika, M.Kom.` | `rina.kartika@politeknik.ac.id` | Dosen Jurusan TIK (Unit `1` / JTIK) | — | Akun dosen pengaju permintaan surat base seed |
| **8** | `Ratna Wulandari, M.T.` | `ratna.wulandari@politeknik.ac.id` | Dosen Jurusan TIK (Unit `1` / JTIK) | — | Akun dosen tambahan |
| **9** | `Agus Prasetyo, M.Kom.` | `agus.prasetyo@politeknik.ac.id` | Dosen Jurusan TIK (Unit `1` / JTIK) | — | Akun dosen tambahan |
| **10** | `Maya Anggraini, M.Kom.` | `maya.anggraini@politeknik.ac.id` | Dosen Jurusan TIK (Unit `1` / JTIK) | — | Akun dosen tambahan |
| **920** | `Dr. Rina Wijaya, S.Kom., M.T.` | `rina.wijaya@politeknik.ac.id` | Dosen Pengajar (Unit `2` / TI) | — | Data master admin (`seeds.sql`) |
| **921** | `Yusuf Hakim, S.T., M.Eng.` | `yusuf.hakim@politeknik.ac.id` | Dosen Pengajar (Unit `101` / JTM) | — | Data master admin (`seeds.sql`) |
| **922** | `Sari Dewanti, S.Ak., M.Ak.` | `sari.dewanti@politeknik.ac.id` | Dosen Pengajar (Unit `104` / JAK) | — | Data master admin (`seeds.sql`) |

### B. Role Mahasiswa

| User ID | Nama | NIM | Kelas / Unit | Email Login | Fokus Skenario Testing |
| :---: | :--- | :--- | :--- | :--- | :--- |
| **1** | `Danar Mahasiswa` | `4332301001` | `5C` · TI (`2`) | `mahasiswa@politeknik.ac.id` | Pemohon dokumen base seed & uji (`TEST-PGJ-5004`, `5008`, `5012`, `5019`, `5023`, `5028`) |
| **101** | `Ahmad Fauzi` | `4332301101` | `5C` · TI (`2`) | `demo1@politeknik.ac.id` | Dokumen selesai + nomor surat (`TEST-PGJ-5034`), ditolak permanen (`TEST-PGJ-5037`), antrean Staff TU (`TEST-PGJ-5032`), dll. |
| **102** | `Dewi Lestari` | `4332301102` | `5C` · TI (`2`) | `demo2@politeknik.ac.id` | Tanda tangan mandiri selesai (`TEST-MND-5035`), langsung dosen (`TEST-DSN-5026`), antrean Staff TU (`TEST-PGJ-5033`), dll. |
| **103** | `Rizki Pratama` | `4332301103` | `5D` · TI (`2`) | `demo3@politeknik.ac.id` | Dokumen **Perlu Revisi** (`TEST-PGJ-5036` — siap uji upload revisi) & **Draf** (`TEST-PGJ-5038` — siap uji kirim draf) |

### C. Role Staff Tata Usaha (`staff_tu`)

| User ID | Nama | NIP | Unit / Kategori | Email Login | Status | Fokus Skenario Testing |
| :---: | :--- | :--- | :--- | :--- | :---: | :--- |
| **2** | `Admin Prodi Teknik Informatika` | `198501012010121001` | TI (`2`) · Layanan Akademik & Kemahasiswaan | `stafftu@politeknik.ac.id` | Aktif | Antrean masuk `checking_staff` (`TEST-PGJ-5032`, `5033`), proses tiket `permintaan_dosen` (`5001`–`5004`), arsip & log |
| **910** | `Rina Wulandari` | `199001012015011001` | TI (`2`) · Admin Prodi | `rina.wulandari@politeknik.ac.id` | Aktif | Admin Prodi TI & D4 TM01 |
| **911** | `Agus Setiawan` | `198802022014011002` | JTIK (`1`) · Admin Jurusan | `agus.setiawan@politeknik.ac.id` | Aktif | Admin Jurusan / Prodi GEO |
| **912** | `Maya Kartika` | `199203032018012003` | JTIK (`1`) · Admin Keuangan | `maya.kartika@politeknik.ac.id` | Aktif | Staff tambahan |
| **913** | `Fajar Nugroho` | `199404042020011004` | TRPL (`3`) · Admin Prodi | `fajar.nugroho@politeknik.ac.id` | **Nonaktif (`is_active=0`)** | Uji akun nonaktif |

### D. Role Master Admin (`master_admin`)

| User ID | Nama | NIP | Email Login | Status |
| :---: | :--- | :--- | :--- | :--- | :---: |
| **900** | `Aulia Rahma` | `198001012005011001` | `admin@politeknik.ac.id` | Aktif |

---

## 3. Direktori Akun Uji Lintas Jurusan (7 Jurusan & 33 Program Studi)

Sistem SIGNET mendukung penuh isolasi persuratan antardepartemen di seluruh **7 Jurusan dan 33 Program Studi** PNJ dengan kredensial terstandarisasi:
- **Password Global**: `password123` untuk seluruh akun.
- **PIN Keamanan Global**: `123456` untuk seluruh Dosen dan Mahasiswa.
- **Skema Penomoran ID Deterministik**:
  - Staff TU: ID `1000 + unit_id` (Email: `tu.<kode_unit>@politeknik.ac.id`)
  - Kajur: ID `2000 + jurusan_id` (Email: `dosen.<kode_jurusan>@politeknik.ac.id`)
  - Sekjur: ID `2000 + 50 + jurusan_id` (Email: `sekjur.<kode_jurusan>@politeknik.ac.id`)
  - Kaprodi: ID `2000 + prodi_id` (Email: `kaprodi.<kode_prodi>@politeknik.ac.id`)
  - Dosen Pengajar: ID `2600 + index` (Email: `dosen.<nama>@politeknik.ac.id`)
  - Mahasiswa: ID `4000 + unit_id` (Mhs 1) / `5000 + unit_id` (Mhs 2) (Email: `mhs.<kode_prodi>@politeknik.ac.id`)

### A. Tabel Akun Utama Perwakilan Lintas Jurusan

| Jurusan / Program Studi | Role | User ID | Nama Akun | Email Login | PIN / Akses |
| :--- | :--- | :---: | :--- | :--- | :---: |
| **Teknik Mesin (JTM - 101)** | Staff TU Jurusan | **1101** | Staff TU Jurusan Teknik Mesin | `tu.jtm@politeknik.ac.id` | — |
| | Kajur | **2101** | Dr. Ir. Budi Santoso, M.T. | `kajur.jtm@politeknik.ac.id` | `123456` |
| | Sekjur | **2151** | Ir. Agus Suryanto, M.T. | `sekjur.jtm@politeknik.ac.id` | `123456` |
| | Dosen Pengajar | **2601** | Ir. Tri Mulyono, M.T. | `dosen.jtm@politeknik.ac.id` | `123456` |
| **D3 Teknik Mesin (201)** | Staff TU Prodi | **1201** | Staff TU D3 Teknik Mesin | `tu.d3-tm@politeknik.ac.id` | — |
| | Kaprodi | **2201** | Dr. Eng. Ahmad Fauzi, S.T., M.Eng. | `kaprodi.d3-tm@politeknik.ac.id` | `123456` |
| | Mahasiswa 1 | **4201** | Arif Rahman (NIM: 2024020101) | `mhs.d3-tm@politeknik.ac.id` | `123456` |
| | Mahasiswa 2 | **5201** | Bunga Lestari (NIM: 2024020102) | `mhs2.d3-tm@politeknik.ac.id` | `123456` |
| **Teknik Elektro (JTE - 103)** | Staff TU Jurusan | **1103** | Staff TU Jurusan Teknik Elektro | `tu.jte@politeknik.ac.id` | — |
| | Kajur | **2103** | Ir. Bambang Sugiarto, M.T. | `kajur.jte@politeknik.ac.id` | `123456` |
| | Sekjur | **2153** | Ir. Dwi Cahyono, M.T. | `sekjur.jte@politeknik.ac.id` | `123456` |
| | Dosen Pengajar | **2603** | Teguh Wibowo, S.T., M.T. | `dosen.jte@politeknik.ac.id` | `123456` |
| **D3 Elektronika Industri (212)** | Staff TU Prodi | **1212** | Staff TU D3 Elektronika Industri | `tu.d3-ei@politeknik.ac.id` | — |
| | Kaprodi | **2212** | Ir. Haryanto, M.T. | `kaprodi.d3-ei@politeknik.ac.id` | `123456` |
| | Mahasiswa 1 | **4212** | Doni Pratama (NIM: 2024021201) | `mhs.d3-ei@politeknik.ac.id` | `123456` |
| **Akuntansi (JAK - 104)** | Staff TU Jurusan | **1104** | Staff TU Jurusan Akuntansi | `tu.jak@politeknik.ac.id` | — |
| | Kajur | **2104** | Dra. Siti Aminah, M.Ak., Ak., CA | `kajur.jak@politeknik.ac.id` | `123456` |
| | Sekjur | **2154** | Drs. Mulyadi, M.M., Ak. | `sekjur.jak@politeknik.ac.id` | `123456` |
| | Dosen Pengajar | **2604** | Sri Wahyuni, S.E., M.Ak. | `dosen.jak@politeknik.ac.id` | `123456` |
| **D3 Akuntansi (218)** | Staff TU Prodi | **1218** | Staff TU D3 Akuntansi | `tu.d3-ak@politeknik.ac.id` | — |
| | Kaprodi | **2218** | Dra. Endang Sulistiyowati, M.Ak. | `kaprodi.d3-ak@politeknik.ac.id` | `123456` |
| | Mahasiswa 1 | **4218** | Fajar Nugraha (NIM: 2024021801) | `mhs.d3-ak@politeknik.ac.id` | `123456` |
| **Teknik Sipil (JTS - 102)** | Kajur | **2102** | Dr. Ir. Wahyu Wibowo, M.T. | `kajur.jts@politeknik.ac.id` | `123456` |
| | Staff TU Jurusan | **1102** | Staff TU Jurusan Teknik Sipil | `tu.jts@politeknik.ac.id` | — |
| **Administrasi Niaga (JAN - 105)** | Kajur | **2105** | Dr. Farida Hanum, M.Si. | `kajur.jan@politeknik.ac.id` | `123456` |
| | Staff TU Jurusan | **1105** | Staff TU Jurusan Administrasi Niaga | `tu.jan@politeknik.ac.id` | — |
| **Teknik Grafika & Penerbitan (JTGP - 106)** | Kajur | **2106** | Drs. Supriyadi, M.Si. | `kajur.jtgp@politeknik.ac.id` | `123456` |
| | Staff TU Jurusan | **1106** | Staff TU Jurusan Teknik Grafika dan Penerbitan | `tu.jtgp@politeknik.ac.id` | — |

---

## 4. Skenario Fokus Testing Isolasi Antarjurusan & Sampel Transaksi

| Skenario | Akun Login Penguji | Dokumen / Tiket Uji | Prosedur & Hal yang Divalidasi |
| :--- | :--- | :--- | :--- |
| **1. Isolasi Antrean Staff TU Antarjurusan** | `tu.jtm@politeknik.ac.id`<br>(Staff TU Mesin, ID 1101) | Dokumen #101 (`PGJ-2026-0301`) | 1. Login sebagai Staff TU Mesin.<br>2. Buka menu **Antrean Verifikasi**.<br>3. **Hasil Valid**: Dokumen #101 dari mahasiswa D3-TM muncul di tabel antrean.<br>4. **Hasil Isolasi**: Dokumen TIK (misal #1 `PGJ-2026-0142`) **sama sekali tidak tampil** (Isolasi Antrean berhasil). |
| **2. Pembatasan Dropdown Dosen Tujuan** | `mhs.d3-tm@politeknik.ac.id`<br>(Mahasiswa Mesin, ID 4201) | Formulir Pengajuan Dokumen Langsung | 1. Login sebagai Mahasiswa D3-TM.<br>2. Buka halaman pengajuan surat langsung ke Dosen.<br>3. Klik dropdown *Dosen Tujuan*.<br>4. **Hasil Valid**: Hanya dosen di lingkungan Teknik Mesin (Ir. Tri Mulyono `dosen.jtm@politeknik.ac.id`, Dr. Ir. Budi Santoso, Dr. Eng. Ahmad Fauzi, dkk) yang tampil.<br>5. **Hasil Isolasi**: Dosen TIK maupun Elektro tidak dapat dipilih oleh mahasiswa Mesin. |
| **3. Verifikasi Bertingkat Kaprodi Mesin** | `kaprodi.d3-tm@politeknik.ac.id`<br>(Kaprodi D3-TM, ID 2201) | Dokumen #102 (`PGJ-2026-0302`, status `in_verification`) | 1. Login sebagai Kaprodi D3-TM.<br>2. Masuk ke tab **Perlu Tindakan > ACC**.<br>3. Verifikasi berkas surat beasiswa mahasiswa Bunga Lestari dengan PIN `123456`.<br>4. Status dokumen berhasil berubah ke `waiting_signature` untuk diteruskan ke Kajur Mesin. |
| **4. Pengesahan & TTD Digital Kajur Elektro** | `kajur.jte@politeknik.ac.id`<br>(Kajur Elektro, ID 2103) | Dokumen #103 (`PGJ-2026-0303`, status `waiting_signature`) | 1. Login sebagai Kajur Elektro.<br>2. Buka menu **Perlu Tindakan > Tanda Tangan**.<br>3. Tinjau surat permohonan visa robotika Doni Pratama.<br>4. Masukkan PIN `123456` dan tandatangani secara digital.<br>5. Dokumen sah terbit dan siap diunduh. |
| **5. Dokumen Resmi Selesai di Akuntansi** | `mhs.d3-ak@politeknik.ac.id`<br>(Mahasiswa Akuntansi, ID 4218) | Dokumen #104 (`PGJ-2026-0304`, status `signed`) | 1. Login sebagai Mahasiswa Akuntansi.<br>2. Buka menu **Riwayat Pengajuan**.<br>3. Dokumen #104 berstatus `signed` dengan nomor resmi `015/PL27.14/PK/2026`.<br>4. Tombol *Unduh Dokumen* aktif dan QR validasi publik mengarah ke instansi resmi. |
| **6. Permintaan Dinas Dosen Non-TIK** | `tu.jtm@politeknik.ac.id`<br>& `tu.jak@politeknik.ac.id` | Tiket #7 (`PMT-2026-0901`) & Tiket #8 (`PMT-2026-0902`) | 1. Login sebagai Staff TU Mesin -> periksa tiket #7 (Tugas Kunjungan Industri Manufaktur dari Ir. Tri Mulyono).<br>2. Login sebagai Staff TU Akuntansi -> periksa tiket #8 (Pengantar Observasi Audit Lapangan dari Sri Wahyuni).<br>3. Lampiran berkas PDF dan XLSX dapat diunduh tanpa error 404. |

---

## 5. Peta Skenario Uji Eksisting (`database/seeds_testing.sql`)

| Fitur / Halaman | Akun Login Uji | ID / Kode Dokumen Uji | Hal yang Diuji |
| :--- | :--- | :--- | :--- |
| **Dosen · Perlu Tindakan > Tanda Tangan** | `verifikator@politeknik.ac.id` | `5001`–`5006` (SP-Magang, 6 dok) & `5007`–`5008` (Lomba, 2 dok) | Dropdown jabatan default *Kaprodi TI*, multi-grup, pagination `> 4` baris (*Tampilkan 2 lainnya*), badge *Mendesak* (`>= 5 hari`), TTD tunggal & TTD Massal (PIN `123456`). `5001`–`5004` langsung terbit (`signed` + nomor surat), `5005`–`5006` lanjut ke TTD Kajur |
| **Dosen · Perlu Tindakan > Tanda Tangan (Kajur)** | `dosen@politeknik.ac.id` | `5009`–`5013` (SK-Aktif, 5 dok) & `5014`–`5015` (MBKM, 2 dok) | Dropdown jabatan default *Kajur JTIK*, pagination *Tampilkan 1 lainnya*, TTD Massal Kajur |
| **Dosen · Perlu Tindakan > ACC (Estafet)** | `verifikator@politeknik.ac.id` | `5016`–`5020` (MBKM, 5 dok) & `5021`–`5022` (SK-Aktif, 2 dok) | Setujui (ACC) tunggal/massal dengan PIN `123456` → dokumen otomatis pindah ke antrean TTD **Kajur (`dosen@politeknik.ac.id`)**; `5021` untuk uji **Tolak / Minta Revisi** |
| **Dosen · Perlu Tindakan > ACC (Kajur)** | `dosen@politeknik.ac.id` | `5023`–`5024` (Lomba) | ACC tahap 2 oleh Kajur |
| **Dosen · Perlu Tindakan > Dari Mahasiswa** | `verifikator@`, `dosen@`, `budi.santoso@` | `5025, 5026, 5039, 5040` (Kaprodi), `5027, 5028, 5041, 5042` (Kajur), `5029`–`5031, 5043` (Budi) | Masing-masing 4 dokumen (tampil semua tanpa terpotong pagination). Uji *Tinjau detail*, *Tanda Tangani* (PIN `123456`), *Tolak*, serta *Alihkan ke TU* (`TEST-DSN-5026` → pindah ke antrean Staff TU) |
| **Dosen · Riwayat (30 Hari Terakhir)** | `verifikator@`, `dosen@` | `5034`, `5036`, `5037` (+ aksi baru) | Tampil langsung pada filter default `30_days` karena timestamp relatif `NOW()`. Uji tombol *Unduh* (aktif jika nomor surat terbit atau status `signed`, abu-abu redup `disabled` jika belum sah) & *Cek Verifikasi* |
| **Dosen · Minta Surat** | `verifikator@`, `dosen@`, `budi.santoso@` | `TEST-PMT-5001` (`baru`), `5002` (`diproses`), `5003` (`selesai`), `5004` (`menunggu_info`), `5005` (`dialihkan`) | Tracking pengajuan surat dinas dosen, nomor dokumen & info penandatangan dinamis, *Unduh Surat Sah* (`TEST-PMT-5003`), *Cek Verifikasi*, serta *Ajukan Ulang* (`TEST-PMT-5005` prefill form) |
| **Staff TU · Pemeriksaan Awal & Permintaan** | `stafftu@politeknik.ac.id` | `TEST-PGJ-5032`, `TEST-PGJ-5033`, `TEST-PMT-5001..5005` | Verifikasi/teruskan ke Kaprodi, kustomisasi alur persetujuan, dan pemrosesan permintaan dosen |
| **Mahasiswa · Revisi & Draf** | `demo3@politeknik.ac.id` | `TEST-PGJ-5036` (`revision_needed`), `TEST-PGJ-5038` (`draft`) | Unggah berkas revisi v2 & kirim pengajuan dari draf |
| **Verifikasi Publik (`/verification`)** | Publik / Role apa saja | `TEST-PGJ-5034` atau `PNJ/TI/2026/0143` (resmi); `TEST-MND-5035` (mandiri) | Validasi QR/kode dokumen resmi & tanda tangan mandiri |

### Detail Dokumen Uji: Perlu Tindakan > Dari Mahasiswa (`TEST-DSN-*`)

Seluruh 12 dokumen di bawah ini menggunakan `route_type = 'langsung_dosen'` sehingga hanya tampil di **Perlu Tindakan > Dari Mahasiswa** (tidak bercampur ke tab **Tanda Tangan** maupun **ACC**):

| Akun Dosen Tujuan | ID & Kode Dokumen | Judul Dokumen | Pemohon (Mahasiswa) | Umur | Fokus Pengujian Aksi |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `verifikator@politeknik.ac.id` (User 3 · Kaprodi TI) | `5025` (`TEST-DSN-5025`) | Lembar Pengesahan Proposal Skripsi Sistem Informasi | Ahmad Fauzi (`4332301101 · 5C`) | 6 jam | **Tinjau** detail PDF, zoom preview |
| `verifikator@politeknik.ac.id` (User 3 · Kaprodi TI) | `5026` (`TEST-DSN-5026`) | Permohonan Pengambilan Data Tugas Akhir di Instansi | Dewi Lestari (`4332301102 · 5C`) | 2 hari | **Alihkan ke TU** → pindah ke antrean Staff TU |
| `verifikator@politeknik.ac.id` (User 3 · Kaprodi TI) | `5039` (`TEST-DSN-5039`) | Logbook Bimbingan Tugas Akhir Bab I-III | Rizki Pratama (`4332301103 · 5D`) | 1 hari | **Tanda Tangani** langsung dengan PIN `123456` |
| `verifikator@politeknik.ac.id` (User 3 · Kaprodi TI) | `5040` (`TEST-DSN-5040`) | Formulir Persetujuan Judul Skripsi Baru | Danar Mahasiswa (`4332301001 · 5C`) | 5 hari | **Tolak** permohonan dengan catatan alasan |
| `dosen@politeknik.ac.id` (User 4 · Kajur JTIK) | `5027` (`TEST-DSN-5027`) | Rekomendasi Akademik Beasiswa LPDP Dalam Negeri | Rizki Pratama | 12 jam | **Tinjau** & **Tanda Tangani** (PIN `123456`) |
| `dosen@politeknik.ac.id` (User 4 · Kajur JTIK) | `5028` (`TEST-DSN-5028`) | Persetujuan Publikasi Jurnal Mahasiswa SINTA 2 | Danar Mahasiswa | 3 hari | **Tinjau** & **Alihkan ke TU** |
| `dosen@politeknik.ac.id` (User 4 · Kajur JTIK) | `5041` (`TEST-DSN-5041`) | Lembar Konsultasi Topik Riset Jurusan TIK | Ahmad Fauzi | 1 hari | **Tanda Tangani** langsung dengan PIN `123456` |
| `dosen@politeknik.ac.id` (User 4 · Kajur JTIK) | `5042` (`TEST-DSN-5042`) | Persetujuan Kelayakan Sidang Komprehensif | Dewi Lestari | 4 hari | **Tolak** dengan catatan penolakan |
| `budi.santoso@politeknik.ac.id` (User 5 · Dosen Biasa) | `5029` (`TEST-DSN-5029`) | Logbook Bimbingan PKL & TA Minggu ke-8 | Ahmad Fauzi | 5 hari | **Tinjau** & filter role dosen biasa |
| `budi.santoso@politeknik.ac.id` (User 5 · Dosen Biasa) | `5030` (`TEST-DSN-5030`) | Berita Acara Seminar Hasil Tugas Akhir | Dewi Lestari | 18 jam | **Tanda Tangani** langsung dengan PIN `123456` |
| `budi.santoso@politeknik.ac.id` (User 5 · Dosen Biasa) | `5031` (`TEST-DSN-5031`) | Persetujuan Pendaftaran Sidang Komprehensif | Rizki Pratama | 4 jam | **Alihkan ke TU** |
| `budi.santoso@politeknik.ac.id` (User 5 · Dosen Biasa) | `5043` (`TEST-DSN-5043`) | Lembar Revisi Pasca Seminar Proposal | Danar Mahasiswa | 2 hari | **Tolak** permohonan dengan alasan |

---

## 4. Catatan Penting Saat Testing

1. **Berkas Fisik PDF & Spesimen TTD:** Seluruh dokumen dummy mengarah ke berkas template resmi di direktori [storage/templates/](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/storage/templates/) (seperti `storage/templates/template_pengantar_magang_prodi_TI.pdf`) dan spesimen TTD [public/assets/images/contoh-tanda-tangan-resmi.png](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/public/assets/images/contoh-tanda-tangan-resmi.png) agar pratinjau PDF/TTD tidak 404.
2. **Jangan Campur Kode `PGJ-*` dengan `TEST-*` Saat Cek:** Data bawaan `seeds.sql` menggunakan ID `1`–`17` (beberapa timestamp bertanggal Oktober 2026), sedangkan data testing menggunakan ID `5001`–`5043` dengan timestamp relatif `DATE_SUB(NOW(), ...)` agar badge umur dan filter 30 hari selalu sinkron.

---

## 5. Ringkasan Pembaruan Logika & Perbaikan (Role Dosen)

Daftar perubahan perilaku dan perbaikan fungsionalitas pada branch `dosen/fixing-debugging`:

1. **Pemisahan Antrean & Penghitung Beranda (`DosenDashboard` & `DocumentWorkflow`):**
   - Dokumen mahasiswa langsung (`route_type = 'langsung_dosen'`) dipisahkan agar **hanya muncul di Perlu Tindakan > Dari Mahasiswa** dan tidak masuk ke hitungan/daftar **Tanda Tangan** maupun **ACC**.
   - `DocumentWorkflow::createSubmission()` menyinkronkan status awal dokumen `langsung_dosen` sesuai aksi langkah pertamanya (`waiting_signature` untuk `sign`, `in_verification` untuk `verify`).
2. **Dropdown Jabatan & Pagination (`ActionController`, `dosen-perlu-tindakan.js`):**
   - Dropdown filter jabatan default memilih jabatan struktural dosen (`kaprodi` / `kajur`) jika relevan dengan seluruh daftar, atau fallback ke `""` (*Semua Jabatan*) pada halaman **Dari Mahasiswa** bila peran dokumen berbeda/campuran.
   - Pagination JS (> 4 baris) hanya menyembunyikan baris ekstra pada halaman tabel yang memiliki tombol `.dpt-show-more-btn`, sehingga kartu di **Dari Mahasiswa** tampil utuh.
3. **Aksi Detail, Modal PIN, & Validasi Form (`ActionController`, `Middleware`, `dosen-perlu-tindakan-detail.js`):**
   - Memperbaiki error PIN detail (`pinForm.getAttribute('action')` agar tidak tertimpa `<input name="action">`), error PIN massal (`UserSignatureCredential::findByUserId` menggantikan `Document::getDb()` yang tidak ada), serta respons JSON 401/403 dari middleware untuk request AJAX.
   - Mengaktifkan tombol zoom pratinjau PDF (`75%`–`150%`) di halaman detail.
   - Mereset `setCustomValidity('')` pada textarea modal **Tolak** dan **Alihkan ke TU** saat diketik atau saat klik *PILIH CEPAT*, agar form tidak terkunci setelah percobaan submit kosong.
4. **Riwayat (`app/Views/dosen/riwayat/index.php`):**
   - Tombol **Unduh Dokumen Sah** kini aktif ketika `!empty($item['letter_number']) || ($item['document_status'] ?? '') === 'signed'` (termasuk dokumen *Dari Mahasiswa* yang sudah ditandatangani serta dokumen *ACC* yang sudah terbit nomor resminya), menggunakan route valid `/documents/download/{id}` + atribut `download`.
   - Status tombol `disabled` (saat dokumen belum sah/belum terbit) dibedakan secara visual menjadi abu-abu redup (`#E2E8F0`, `cursor: not-allowed`).
5. **Minta Surat & Tanda Tangan Mandiri (`PermintaanDosen`, `MintaSuratController`, `minta-surat/*`, `tanda-tangan-sendiri/index.php`):**
   - Menambahkan endpoint `/dosen/minta-surat/{id}/download`, prefill *Ajukan Ulang* (`?reapply={id}`), dan alias `/verifikasi`, `/document/download/{id}`, `/document/preview/{id}`.
   - `PermintaanDosen::getDetail()` dan `getListByRequester()` kini melakukan `LEFT JOIN documents` agar nomor dokumen (`letter_number` / `submission_code`) dan info penandatangan tampil dinamis alih-alih nilai statis hardcoded.
   - Menambahkan atribut `download` pada tombol unduh di **Tanda Tangan Mandiri**.
