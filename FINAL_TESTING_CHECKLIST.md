# Checklist & Alur Final Testing SIGNET

> **Referensi Akun & Skenario:** Lihat [TESTING_GUIDE.md](TESTING_GUIDE.md) untuk daftar lengkap kredensial akun uji, ID dokumen dummy (`TEST-*`), dan skema penomoran lintas jurusan.
>
> - **Password Global Semua Akun Uji:** `password123`
> - **PIN Keamanan TTD / ACC (6 Digit):** `123456`

---

## Fase 1: Persiapan Environment & Reset Data Uji

- [ ] Pastikan layanan PostgreSQL aktif (`signet_db` di `127.0.0.1:5432`, user `postgres`) dan ekstensi `pdo_pgsql` / `pgsql` aktif sesuai konfigurasi di `config/database.php` dan `.env`.
- [ ] Jalankan reset & seeding ulang database agar data dasar dan data uji bersih:
  ```powershell
  php bin/run-seeder.php --fresh --with-testing
  ```
  *(Alternatif manual berurutan: `database/schema.sql` → `database/plpgsql.sql` → `database/seeds.sql` → `database/seeds_testing.sql`)*
- [ ] Pastikan berkas fisik template di `storage/templates/` dan spesimen TTD di `public/assets/images/contoh-tanda-tangan-resmi.png` tersedia agar preview PDF/TTD tidak `404`.

---

## Fase 2: Automated Regression Testing

Jalankan seluruh test suite otomatis berikut sebelum memulai UAT manual:

- [ ] **Unit & Integration Tests:**
  ```powershell
  php bin/run-all-unit-tests.php
  ```
- [ ] **Workflow Test:**
  ```powershell
  php bin/test-workflow.php
  ```
- [ ] **Master Admin Routing:**
  ```powershell
  php bin/test-master-admin-routing.php
  ```
- [ ] **Dynamic Views:**
  ```powershell
  php bin/test-dynamic-views.php
  ```
- [ ] **Smoke Test:**
  ```powershell
  php bin/smoke-test.php
  ```

---

## Fase 3: UAT / Manual Testing End-to-End per Role

### A. Autentikasi, Keamanan & Verifikasi Publik
- [ ] Uji login & logout untuk seluruh role (`mahasiswa`, `staff_tu`, `dosen`, `master_admin`).
- [ ] Uji login akun nonaktif (`fajar.nugroho@politeknik.ac.id`, `is_active=0`) → harus ditolak.
- [ ] Uji akses URL tidak dikenal → tampil halaman `404`; uji akses endpoint lintas role → ditolak `403`.
- [ ] Uji **Verifikasi Publik** (`/verification` atau `/verifikasi`):
  - [ ] Kode dokumen resmi (`TEST-PGJ-5034` / `PNJ/TI/2026/0143`) → tampil valid dengan nomor surat & instansi resmi.
  - [ ] Kode tanda tangan mandiri (`TEST-MND-5035`) → tampil valid sebagai TTD mandiri.
- [ ] Uji halaman **Pengaturan / Credentials** (ubah PIN / profil & validasi saat input PIN salah).

### B. Role Mahasiswa (`mahasiswa@`, `demo1@`, `demo2@`, `demo3@politeknik.ac.id`)
- [ ] **Katalog & Detail Template:** Buka katalog template, cek preview PDF & aturan pengajuan.
- [ ] **Pengajuan Dokumen Resmi:** Ajukan surat baru (termasuk opsi `SYS-LAINNYA` / alur usulan), pastikan validasi file PDF & marker berjalan.
- [ ] **Pengajuan Draf & Revisi (`demo3@politeknik.ac.id`):**
  - [ ] Kirim draf `TEST-PGJ-5038` hingga masuk ke antrean.
  - [ ] Unggah berkas revisi v2 pada `TEST-PGJ-5036` (`revision_needed`).
- [ ] **Pengajuan Langsung ke Dosen:** Pastikan dropdown *Dosen Tujuan* hanya menampilkan dosen sesuai jurusan mahasiswa.
- [ ] **Tanda Tangan Mandiri:** Uji proses TTD sendiri & unduh hasil (`TEST-MND-5035`).
- [ ] **Riwayat & Dokumen Saya:** Cek dokumen berstatus `signed` (`TEST-PGJ-5034`) dapat diunduh dan `rejected` (`TEST-PGJ-5037`) menampilkan alasan penolakan.

### C. Role Staff TU (`stafftu@`, `rina.wulandari@`, `agus.setiawan@politeknik.ac.id`)
- [ ] **Beranda & Antrean Verifikasi:**
  - [ ] Proses `TEST-PGJ-5032` & `TEST-PGJ-5033` (`checking_staff`): centang checklist verifikasi, lalu teruskan ke Kaprodi.
  - [ ] Uji kustomisasi alur persetujuan (*Change Route*) dan kembalikan dokumen ke mahasiswa untuk revisi.
- [ ] **Permintaan Surat Dosen:**
  - [ ] Proses tiket `TEST-PMT-5001..5005`: ubah status, unggah surat hasil/lampiran, dan terbitkan surat sah.
- [ ] **Pengajuan Saya & Pengajuan Massal (Batch):** Uji pengajuan oleh staff dan batch submission.
- [ ] **Jenis Dokumen & Template Surat:** Uji tambah/edit aturan jenis dokumen & versi template.
- [ ] **Arsip & Log Aktivitas:** Pastikan dokumen selesai masuk arsip, filter tanggal/unit berfungsi, dan log aktivitas tercatat.

### D. Role Dosen & Pejabat Struktural

#### 1. Kaprodi TI (`verifikator@politeknik.ac.id`)
- [ ] **Perlu Tindakan > Tanda Tangan:** Cek default dropdown jabatan *Kaprodi TI*, pagination `> 4` baris (*Tampilkan 2 lainnya* pada `5001`–`5008`), badge *Mendesak*, zoom preview PDF (`75%`–`150%`), TTD tunggal & TTD Massal (PIN `123456`).
- [ ] **Perlu Tindakan > ACC:** ACC estafet `5016`–`5020` (berpindah ke antrean TTD Kajur) dan uji **Tolak / Minta Revisi** pada `5021`.
- [ ] **Perlu Tindakan > Dari Mahasiswa:** Uji *Tinjau* (`5025`), *Alihkan ke TU* (`TEST-DSN-5026` → cek masuk ke antrean Staff TU), *Tanda Tangani* (`5039`), dan *Tolak* (`5040`).

#### 2. Kajur JTIK (`dosen@politeknik.ac.id`)
- [ ] **Perlu Tindakan > Tanda Tangan:** Cek default dropdown jabatan *Kajur JTIK*, pagination (`5009`–`5015`), TTD Massal, serta dokumen estafet dari Kaprodi.
- [ ] **Perlu Tindakan > ACC & Dari Mahasiswa:** Uji ACC tahap 2 (`5023`–`5024`) serta aksi pada `5027`, `5028`, `5041`, `5042`.

#### 3. Dosen Biasa (`budi.santoso@politeknik.ac.id`)
- [ ] Cek dropdown jabatan, dan uji seluruh aksi **Dari Mahasiswa** (`5029`–`5031`, `5043`).

#### 4. Menu Lainnya (Semua Akun Dosen)
- [ ] **Minta Surat:** Cek status `TEST-PMT-5001..5005`, *Unduh Surat Sah* (`TEST-PMT-5003`), dan *Ajukan Ulang* (`TEST-PMT-5005` prefill form).
- [ ] **Riwayat (30 Hari Terakhir):** Pastikan tombol *Unduh* aktif untuk dokumen sah (`signed` / bernomor surat) dan `disabled` untuk yang belum sah.
- [ ] **Tanda Tangan Mandiri:** Uji TTD mandiri & unduh hasil.

### E. Role Master Admin (`admin@politeknik.ac.id`)
- [ ] **Kelola Pengguna & Dosen:** Uji tambah/edit/aktivasi-nonaktif user dan sinkronisasi data dosen.
- [ ] **Reset PIN:** Uji reset PIN user (`123456` / PIN baru) dan verifikasi user dapat melakukan TTD dengan PIN hasil reset.
- [ ] **Jabatan Struktural / Suksesi & Template Scope:** Uji perubahan pejabat struktural (Kaprodi/Kajur/Sekjur) dan cakupan template per unit.

### F. Isolasi Lintas Jurusan (7 Jurusan & 33 Prodi)
- [ ] **Isolasi Antrean Staff TU:** Login `tu.jtm@politeknik.ac.id` → dokumen `#101` (`PGJ-2026-0301`) tampil, sedangkan dokumen TIK (`#1` / `PGJ-2026-0142`) **tidak tampil**.
- [ ] **Isolasi Dropdown Dosen:** Login `mhs.d3-tm@politeknik.ac.id` → dropdown *Dosen Tujuan* hanya menampilkan dosen Teknik Mesin.
- [ ] **Verifikasi & Pengesahan Lintas Jurusan:**
  - [ ] `kaprodi.d3-tm@politeknik.ac.id` ACC dokumen `#102` → status pindah ke `waiting_signature`.
  - [ ] `kajur.jte@politeknik.ac.id` TTD dokumen `#103` → dokumen terbit.
  - [ ] `mhs.d3-ak@politeknik.ac.id` unduh dokumen selesai `#104` (`015/PL27.14/PK/2026`) & cek QR validasi publik.
- [ ] **Permintaan Dinas Non-TIK:** Login `tu.jtm@politeknik.ac.id` (Tiket `#7`) & `tu.jak@politeknik.ac.id` (Tiket `#8`), pastikan lampiran PDF/XLSX terunduh tanpa `404`.

---

## Fase 4: Uji Non-Fungsional & Sign-Off

- [ ] **Responsiveness (Desktop & Mobile):** Cek sidebar, topbar, tabel, dan modal di layar kecil pada setiap role.
- [ ] **Notifikasi:** Cek dropdown notifikasi di setiap role ter-update saat dokumen diajukan, di-ACC, ditolak, atau ditandatangani.
- [ ] **Validasi Upload & Error Handling:** Uji upload file non-PDF / ukuran berlebih / PDF tanpa marker yang disyaratkan.
- [ ] **Final Sign-Off:** Pastikan tidak ada error pada log PHP/web server, seluruh regression test hijau, dan seluruh temuan/bug kritis sudah ditutup.
