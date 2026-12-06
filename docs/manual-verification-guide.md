# Panduan Verifikasi Pengujian Manual Antarmuka Bebas Data Hardcoded

Dokumen ini menyediakan panduan verifikasi klik manual langkah-demi-langkah bagi pengembang dan penguji untuk memvalidasi bahwa seluruh data pada antarmuka **Beranda Staff TU**, **Tanda Tangan Mandiri Mahasiswa**, dan **Riwayat & Log Audit Staff TU** telah 100% dinamis terintegrasi ke basis data PostgreSQL `signet_db` tanpa ada string fiktif atau data tiruan hardcoded.

---

## 1. Persiapan Lingkungan Uji

1. **Jalankan Server Lokal PHP:**
   ```bash
   php -S localhost:8000 -t public
   ```
2. **Pastikan Basis Data PostgreSQL Aktif:**
   - Basis data: `signet_db` (port `5432`)
   - Kredensial akun uji:
     * **Staff TU**: `stafftu@politeknik.ac.id` / `password123`
     * **Mahasiswa**: `mahasiswa@politeknik.ac.id` / `password123`

---

## 2. Skenario Pengujian 1: Verifikasi Beranda Staff TU (`/staff/dashboard`)

### Kredensial Akun:
- **Email**: `stafftu@politeknik.ac.id`
- **Kata Sandi**: `password123`

### Langkah-langkah Pengujian:
1. Buka browser dan akses halaman login: `http://localhost:8000/login`.
2. Masukkan email dan kata sandi Staff TU, lalu klik **Masuk**.
3. Sistem akan mengarahkan ke URL: `http://localhost:8000/staff/dashboard`.
4. **Verifikasi Header & Sapaan:**
   - [x] Sapaan header menampilkan nama profil nyata dari tabel `staff` (misal: *"Admin Prodi Teknik Informatika"* atau *"Danar Staff"*).
   - [x] Badge unit akademik menampilkan *"Teknik Informatika"* atau unit akademik staf terkait, bukan teks tiruan statis.
5. **Verifikasi 4 Kartu Metrik Statistik:**
   - [x] Nilai angka pada kartu:
     * **Perlu Diperiksa**
     * **Menunggu Pejabat**
     * **Pengajuan dalam Proses**
     * **Permintaan Dosen**
     mencerminkan jumlah baris nyata pada basis data `signet_db` sesuai lingkup unit akademik staf.
6. **Verifikasi Banner Peringatan Tertunda:**
   - [x] Jika tidak ada dokumen berstatus `checking_staff` yang berumur > 48 jam, banner peringatan tidak muncul (bebas *false alarm*).
   - [x] Jika ada dokumen tertunda > 2 hari, banner peringatan muncul dengan jumlah dokumen yang tepat.
7. **Verifikasi Tabel "Terlama Menunggu Pemeriksaan":**
   - [x] **Nihil Mock String**: Pastikan nama fiktif *"Bagas Wicaksono"* dan NIM tiruan (`2107411001`, `2107411002`, dsb.) **TIDAK ADA**.
   - [x] Setiap baris dokumen menampilkan kode pengajuan nyata (misal: `PGJ-2026-xxxx`), judul pengajuan asli, nama pemohon dan NIM yang terdaftar di basis data.
   - [x] Stepper rantai alur persetujuan ter-render dinamis dari tabel `document_approval_steps` dengan penanda langkah aktif.
   - [x] Klik tombol **Periksa** pada baris dokumen: browser akan membuka halaman telaah verifikasi dokumen bersangkutan (`/staff/queue/verify/{id}` atau `/staff/queue/detail/{id}`).
   - [x] Jika antrean dokumen sedang kosong, tabel menampilkan blok *empty state* yang rapi.

---

## 3. Skenario Pengujian 2: Verifikasi Tanda Tangan Mandiri Mahasiswa (`/self-sign`)

### Kredensial Akun:
- **Email**: `mahasiswa@politeknik.ac.id`
- **Kata Sandi**: `password123`

### Langkah-langkah Pengujian:
1. Keluar dari sesi staf atau gunakan jendela *Incognito*, lalu buka: `http://localhost:8000/login`.
2. Masukkan kredensial mahasiswa dan klik **Masuk**.
3. Akses menu samping **Tanda Tangan Sendiri** atau langsung ke: `http://localhost:8000/self-sign`.
4. **Verifikasi Kartu "Tanda Tangan Saya" (Sisi Kanan):**
   - [x] Menampilkan gambar spesimen tanda tangan aktif dari kolom `user_signature_credentials.signature_image` via URL `asset()`.
   - [x] Label tanggal pembaruan menampilkan tanggal nyata dari kolom `user_signature_credentials.updated_at` dengan format bahasa Indonesia (misal: *"Diperbarui 17 Nov 2026"*).
   - [x] **Nihil Mock String**: Pastikan string statis *"Diperbarui 3 Sep 2026"* **TIDAK ADA**.
5. **Verifikasi Tabel Dokumen Riwayat Tanda Tangan Mandiri:**
   - [x] **Nihil Mock String**: Pastikan nama berkas tiruan:
     * *"Surat_Pernyataan_Kesanggupan.pdf"*
     * *"Formulir_Bimbingan_PKL_Minggu_4.pdf"*
     * *"Surat_Permohonan_Cuti_Akademik.pdf"*
     * *"Surat_Pernyataan_Orisinalitas.pdf"*
     * *"TS/2026/0412"*
     **TIDAK MUNCUL** pada tabel.
   - [x] Jika akun mahasiswa belum pernah menandatangani dokumen mandiri, tabel menampilkan pesan *empty state* otentik (*"Belum ada dokumen yang ditandatangani"*).
   - [x] Jika mahasiswa telah memiliki dokumen mandiri (misal `MND-2026-xxxx`), tabel menampilkan baris dokumen riil tersebut.
6. **Verifikasi Tautan Aksi pada Tabel:**
   - [x] Klik ikon / tombol **Unduh**: Browser mengunduh berkas PDF asli dokumen tersebut dari sistem penyimpanan.
   - [x] Klik ikon / tautan **Verifikasi**: Membuka halaman verifikasi publik `/verification?code={tracking_number}` dengan kode dokumen asli yang terisi secara valid.

---

## 4. Skenario Pengujian 3: Verifikasi Riwayat & Log Audit Staff TU (`/staff/logs`)

### Kredensial Akun:
- **Email**: `stafftu@politeknik.ac.id`
- **Kata Sandi**: `password123`

### Langkah-langkah Pengujian:
1. Masuk kembali sebagai Staff TU dan buka URL: `http://localhost:8000/staff/logs`.
2. **Verifikasi Header Identitas:**
   - [x] Badge unit kerja pada header menampilkan unit kerja dinamis staf (misal: *"Teknik Informatika"* atau *"Admin Prodi Teknik Informatika"*), bukan teks hardcoded statis.
3. **Verifikasi Tab 1: Log Aktivitas (`?tab=aktivitas`):**
   - [x] **Nihil Mock String**: Nama fiktif Figma (*"Nadia Putri"*, *"Kaylay"*, *"Rudi Hartono"*) **TIDAK ADA** pada dropdown filter pelaku maupun baris log.
   - [x] Seluruh baris log ditarik langsung dari tabel `audit_logs` dengan format waktu, nama aktor, dan deskripsi tindakan yang nyata.
   - [x] Uji klik sub-filter kategori: *Semua*, *Pemeriksaan*, *Pengajuan*, *Nomor*, *Alur*. Pastikan filter memperbarui daftar dengan benar sesuai kategori aksi.
4. **Verifikasi Tab 2: Log Alur (`?tab=alur`):**
   - [x] Klik tab **Log Alur**.
   - [x] Sistem menampilkan riwayat penyesuaian alur persetujuan dokumen berdasarkan rekam jejak `audit_logs` dengan pembedahan `changes_json` (alur sebelum vs sesudah).
   - [x] Nihil nama fiktif mock hardcoded.
5. **Verifikasi Tab 3: Dokumen Langsung ke Dosen (`?tab=dosen`):**
   - [x] Klik tab **Dokumen Langsung ke Dosen**.
   - [x] Menampilkan rekam jejak pengajuan langsung atau permintaan surat dinas dosen dari tabel `documents` / `permintaan_dosen`.
   - [x] Nihil nama fiktif mock hardcoded.
6. **Verifikasi Tab 4: Pengaturan (`?tab=pengaturan`):**
   - [x] Klik tab **Pengaturan**.
   - [x] Menampilkan log perubahan parameter konfigurasi sistem (format nomor surat, jabatan, dsb.) dari `audit_logs`.
   - [x] Nihil nama fiktif mock hardcoded.

---

## 5. Ringkasan Eksekusi Pengujian Otomatis

Seluruh kriteria penerimaan di atas dapat diverifikasi secara instan menggunakan dua runner otomatis CLI:

1. **Uji Integrasi Bebas Mock & Korelasi Antarmuka:**
   ```bash
   php bin/test-dynamic-views.php
   ```
   *Ekspektasi Hasil:* `26/26 PASS (100.0%)`

2. **Uji Alur Kerja Bisnis & Layanan Nomor Surat:**
   ```bash
   php bin/test-workflow.php
   ```
   *Ekspektasi Hasil:* `33/33 PASS (100.0%)`
