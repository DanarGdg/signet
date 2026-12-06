# 📨 MODUL 5: Runbook E2E Testing — Permintaan Surat Dinas Dosen & Pengajuan Staff TU

Dokumen ini adalah panduan **klik-per-klik berurutan** khusus untuk menguji **Modul 5** yang mencakup seluruh alur administrasi surat dinas & operasional **Staff TU**:
1. **Dosen Minta Surat** (`/dosen/minta-surat*`) ↔ **Staff TU Permintaan Dosen** (`/staff/permintaan-dosen*`)
2. **Staff TU Ajukan Dokumen Atas Nama** (`Mahasiswa`, `Dosen`, `Surat internal jurusan` di `/staff/submissions/create`) & **Pengajuan Saya** (`/staff/pengajuan-saya/*`)
3. **Staff TU Pengajuan Massal / *Batch*** (`/staff/batch` → `/staff/batch/result`)
4. **Arsip Surat + Drawer Detail** (`/staff/archive`) & **Riwayat / Log Aktivitas 4 Tab** (`/staff/logs`)
5. **Validasi Negatif, Siklus Revisi/Penarikan, Isolasi Unit, & Proteksi Keamanan (IDOR / *Route Guard*)**

- **100% Data Uji Baru via UI:** Seluruh skenario membuat tiket `PMT-YYYY-XXXX` dan pengajuan `PGJ-YYYY-XXXX` baru dari antarmuka tanpa bergantung pada data *seed* lama.
- **Standar Ekspektasi Bisnis Ideal:** Bagian **Ekspektasi** ditulis berdasarkan perilaku bisnis yang seharusnya, dilengkapi blok **🔍 Titik Amatan Rawan Bug** agar ketidaksesuaian implementasi langsung tertangkap jelas sebagai `[ ] Tidak Sesuai` saat Anda mengetes.

---

## ⚙️ Persiapan 2 Menit Sebelum Mulai

1. Pastikan server berjalan:
   ```bash
   php -S localhost:8000 -t public
   ```
2. Siapkan **Window/Profil Browser terpisah** agar sesi antarpengguna tidak saling menimpa:

| Window | Peran | Email Login | Password | PIN | Kegunaan di Modul 5 |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Window C1** | **Dosen Pemohon (JTIK)** | `rina.kartika@politeknik.ac.id` | `password123` | `123456` | Pemohon tiket `Minta Surat` (`PMT-...`), uji `Ajukan Ulang` (`?reapply`), `Batalkan`, & `Unduh` |
| **Window B1** | **Staff TU Prodi TI** | `stafftu@politeknik.ac.id` | `password123` | — | Memproses Permintaan Dosen, Ajukan Dokumen Atas Nama, Pengajuan Saya, Batch, Arsip, & Log |
| **Window B2** | **Staff TU Jurusan JTIK** | `agus.setiawan@politeknik.ac.id` *(dan `tu.jtm@politeknik.ac.id` di Case 11)* | `password123` | — | Uji `Buat Surat` resmi dari tiket (`?from_request`), Surat Internal Jurusan, & uji isolasi antar-Staff TU |
| **Window C2** | **Dosen Pejabat (Kaprodi TI)** | `verifikator@politeknik.ac.id` | `password123` | `123456` | Penandatangan tahap 1 (`SP-MAGANG-TI` / `ACC-MBKM`) & uji `Minta Revisi` |
| **Window C3** | **Dosen Pejabat (Kajur / Sekjur JTIK) & Dosen Lain** | `dosen@politeknik.ac.id` (Kajur) · `hendra.wijaya@politeknik.ac.id` (Sekjur) · `budi.santoso@politeknik.ac.id` (Dosen Lain) | `password123` | `123456` | TTD akhir Kajur, ACC Sekjur (Case 4–6), & uji IDOR lintas-dosen (`budi.santoso@` di Case 11) |
| **Window A** | **Mahasiswa (TI)** | `mahasiswa@politeknik.ac.id` (`NIM 4332301001`) | `password123` | `123456` | Cek sinkronisasi pengajuan atas nama Mahasiswa & uji *Cross-Role Guard* |
| **Window D** | **Publik (Tanpa Login)** | *Incognito / Guest* | — | — | Verifikasi keaslian surat resmi di `http://localhost:8000/verification` |

3. **Panduan Praktis Menyiapkan Berkas Uji (Batch & Lampiran — Tanpa Mengotori Repo)**:
   - **PDF Berpenanda Lengkap (`Kaprodi` + `Kajur`):** `storage/templates/template_pengantar_magang_prodi_TI.pdf` (memuat `{{nomor_surat}}`, `{{qr_verifikasi}}`, `{{ttd_kaprodi}}`, `{{ttd_kajur}}`).
   - **PDF Berpenanda `Kajur` Saja (atau `Sekjur [ACC]` → `Kajur [TTD]`):** `storage/templates/template_rekomendasi_lomba_jtik.pdf` atau `storage/templates/template_surat_aktif_jtik.pdf` (memuat `{{nomor_surat}}`, `{{qr_verifikasi}}`, `{{ttd_kajur}}`).
   - **PDF Tanpa Penanda Surat Resmi (untuk Uji Negatif Case 9 & 10):** `storage/templates/template_bebas_pustaka_mandiri.pdf` (tidak memuat `{{nomor_surat}}`, `{{ttd_kaprodi}}`, maupun `{{ttd_kajur}}`).
   - **Berkas Uji Pengajuan Massal (*Batch* Case 6 & Case 10):** Buat folder sementara di luar repo (mis. `Downloads\uji-batch\`) lalu salin `template_pengantar_magang_prodi_TI.pdf` menjadi beberapa nama berikut *(bisa lewat Explorer atau jalankan 1 baris PowerShell opsional di bawah)*:
     ```powershell
     New-Item -ItemType Directory -Force "$HOME\Downloads\uji-batch" | Out-Null; Copy-Item "storage\templates\template_pengantar_magang_prodi_TI.pdf" "$HOME\Downloads\uji-batch\4332301001_Danar_Mahasiswa.pdf"; Copy-Item "storage\templates\template_pengantar_magang_prodi_TI.pdf" "$HOME\Downloads\uji-batch\4332301101_Ahmad_Fauzi.pdf"; Copy-Item "storage\templates\template_pengantar_magang_prodi_TI.pdf" "$HOME\Downloads\uji-batch\berkas_manual_dewi.pdf"; Copy-Item "storage\templates\template_pengantar_magang_prodi_TI.pdf" "$HOME\Downloads\uji-batch\nama_salah_tanpa_nim.pdf"; Copy-Item "storage\templates\template_pengantar_magang_prodi_TI.pdf" "$HOME\Downloads\uji-batch\9999999999_Mahasiswa_Fiktif.pdf"; Copy-Item "storage\templates\template_pengantar_magang_prodi_TI.pdf" "$HOME\Downloads\uji-batch\202420101_Mahasiswa_Mesin.pdf"; Copy-Item "storage\templates\template_bebas_pustaka_mandiri.pdf" "$HOME\Downloads\uji-batch\4332301103_Rizki_Pratama.pdf"
     ```
   - **Lampiran Pendukung Non-PDF (Opsional Case 1 & Case 8):** Siapkan 1 file `.docx` / `.xlsx` kecil (< 10 MB) untuk lampiran valid, dan 1 file `.png`/`.jpg` (mis. `public/assets/images/contoh-tanda-tangan-resmi.png`) untuk uji penolakan format.

---

## 📊 Daftar 11 Case di Modul 5

| Case | Jenis | Skenario | Akun Utama | Status |
| :--- | :---: | :--- | :--- | :---: |
| **Case 1** | Positive | Dosen Minta Surat (`PMT-...`) → Staff TU **Kirim Langsung ke Dosen** → Unduh Hasil | `rina.kartika@` & `stafftu@` | ⬜ |
| **Case 2** | Positive | Dosen Minta Surat `Lainnya` → Staff TU **Buat Surat** Resmi (`?from_request`) → TTD Kajur → Selesai | `rina.kartika@`, `agus.setiawan@`, `dosen@` | ⬜ |
| **Case 3** | Positive/Edge | **Tolak Permintaan** → Dosen **Ajukan Ulang** (`?reapply`) + **Batalkan Permintaan** Tiket `Baru` | `rina.kartika@` & `stafftu@` | ⬜ |
| **Case 4** | Positive | Staff TU **Ajukan Dokumen Atas Nama** 3 Subjek (`Mahasiswa`, `Dosen`, `Surat internal jurusan`) & Filter | `stafftu@` & `agus.setiawan@` | ⬜ |
| **Case 5** | Edge | **Tarik Pengajuan** (Sebelum vs Sesudah TTD Pertama) & Siklus **Perlu Revisi** → **Ajukan Ulang** (`?from`) | `stafftu@`, `agus.setiawan@`, `hendra.wijaya@`, `verifikator@`, `dosen@` | ⬜ |
| **Case 6** | Positive | **Pengajuan Massal (*Batch*)**: Auto-Match `NIM_Nama.pdf` + Pilih Manual → `/staff/batch/result` | `stafftu@politeknik.ac.id` | ⬜ |
| **Case 7** | Edge | **Arsip Surat** (`/staff/archive` + Drawer Detail) & **Riwayat/Log 4 Tab** (`/staff/logs` + Modal Detail) | `stafftu@politeknik.ac.id` | ⬜ |
| **Case 8** | Negative | Validasi Negatif Form **Minta Surat Dosen** & Modal Aksi **Permintaan Dosen TU** | `rina.kartika@` & `stafftu@` | ⬜ |
| **Case 9** | Negative | Validasi Negatif **Ajukan Dokumen Staff TU** (Field, Rute, Berkas/Penanda) & **Tarik Tanpa Alasan** | `stafftu@politeknik.ac.id` | ⬜ |
| **Case 10** | Negative | Validasi Negatif **Batch** (*All-or-Nothing*, Format Nama, NIM Luar Unit, Tanpa Penanda, Refresh Result) | `stafftu@politeknik.ac.id` | ⬜ |
| **Case 11** | Security | Isolasi IDOR Antar-Dosen, IDOR Antar-Staff TU, Isolasi Lintas-Jurusan (`tu.jtm@`), & *Cross-Role Guard* | Lintas Akun | ⬜ |

---

## ✅ CASE 1: Dosen Minta Surat → Staff TU *Kirim Langsung ke Dosen* (`Tanpa Alur Pejabat`)

> **Tujuan:** Menguji alur pembuatan tiket permintaan surat oleh Dosen beserta lampiran pendukung, pemeriksaan oleh Staff TU, pengiriman berkas jadi secara langsung (`Kirim Langsung ke Dosen`), hingga pengunduhan berkas oleh Dosen pemohon.

- [ ] **Langkah 1.1 — Dosen Membuat Permintaan Surat Baru dengan Lampiran**
  - **Window & Akun:** Window C1 — `rina.kartika@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/dosen/minta-surat` → `http://localhost:8000/dosen/minta-surat/create`
  - **Aksi:**
    1. Buka menu **Minta Surat** (`/dosen/minta-surat`), periksa kondisi awal tab **`Aktif`**, **`Selesai`**, dan **`Ditolak`**, lalu klik tombol buat permintaan baru (`/dosen/minta-surat/create`).
    2. Isi formulir permintaan surat:
       - **Jenis Surat:** pilih **`Surat Rekomendasi Lomba`** *(atau salah satu jenis aktif di dropdown)*
       - **Tujuan Surat (`target_recipient`):** `"Panitia Gemastik Nasional"`
       - **Perihal / Keperluan (`purpose`):** `"Case 1 - Permohonan Surat Pengantar Dosen Pembimbing Lomba"`
       - **Tanggal Kegiatan (`activity_date`):** pilih tanggal minggu depan
       - **Batas Waktu Dibutuhkan (`needed_by`):** pilih tanggal **3 hari dari hari ini**
       - **Unit Penangan:** pilih kartu **`Staff TU Program Studi`** → pilih **`Teknik Informatika`**
       - **Usulan Penandatangan (`signer_role`):** biarkan **`Biar Staff TU yang menentukan`**
       - **Catatan (`requester_note`):** `"Mohon dibantu penerbitan surat pengantar langsung, lampiran terlampir."`
    3. Unggah 1–2 berkas lampiran pendukung (mis. `storage/templates/template_rekomendasi_lomba_jtik.pdf` dan bila ada 1 file `.docx`/`.xlsx` ≤ 10 MB), lalu klik **`Kirim Permintaan`**.
  - **Ekspektasi:**
    - Muncul modal konfirmasi berhasil dengan kode tiket otomatis **`PMT-2026-xxxx`**. *(Catat Kode & ID Tiket Case 1: `________________`)*
    - Klik **`Lihat Permintaan`** (`/dosen/minta-surat/{id}`): rincian tiket, hitung mundur batas waktu (*`X hari lagi`*), daftar lampiran, dan tombol **`Batalkan Permintaan`** tampil dengan badge status **`Baru`**.
    - Di daftar `/dosen/minta-surat` tab **`Aktif`**, tiket muncul berstatus **`Baru`**. *(🔍 Titik Amatan: periksa juga apakah di halaman `/dosen/minta-surat` tersedia kolom pencarian tiket & apakah tombol "Pengajuan Massal" di header form create berfungsi atau masih tautan kosong `#`.)*
  > **Catatan Langkah 1.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.2 — Staff TU Meninjau Tiket & Mengirim Berkas Jadi (`Kirim Langsung ke Dosen`)**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/staff/permintaan-dosen`
  - **Aksi:**
    1. Buka menu **Permintaan Dosen** (`/staff/permintaan-dosen`). Periksa 4 kartu statistik di atas (`BARU`, `DIPROSES`, `MENUNGGU INFO DOSEN`, `SELESAI BULAN INI`) dan pastikan angka `BARU` bertambah.
    2. Uji ketik `"Gemastik"` atau kode `PMT-2026-xxxx` di kolom pencarian (`Cari perihal atau nama dosen`) dan cek tab **`Baru`** → klik tiket Case 1 untuk membuka `/staff/permintaan-dosen/{id}`.
    3. Di halaman detail, pastikan data pemohon (`Dr. Rina Kartika, M.Kom.`), tujuan, keperluan, catatan, dan berkas lampiran tampil serta lampiran dapat dibuka/diunduh.
    4. Klik tombol **`Kirim Langsung ke Dosen`** untuk membuka modal *"Kirim langsung ke dosen"*:
       - *(🔍 Titik Amatan UI: perhatikan apakah modal langsung menampilkan nama berkas dummy `{Judul}_Final.pdf` "✓ Berkas siap dikirim" padahal Anda belum memilih file!)*
       - Klik pilih/ganti berkas (`sent_file`) lalu unggah file PDF hasil (mis. `storage/templates/template_rekomendasi_lomba_jtik.pdf`).
       - Isi catatan pengiriman (`note`): `"Surat pengantar sudah kami siapkan dan siap digunakan."`
       - Centang kotak **`Saya memahami surat ini dikirim tanpa tanda tangan pejabat.`** → klik **`Kirim ke Dosen`**.
  - **Ekspektasi:**
    - Muncul flash sukses **`Surat berhasil dikirimkan ke dosen pemohon.`**
    - Status tiket berubah dari `Baru` menjadi **`Selesai`**, berpindah dari tab `Semua Aktif`/`Baru` ke tab **`Selesai`**, dan metrik `SELESAI BULAN INI` bertambah.
  > **Catatan Langkah 1.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.3 — Dosen Memeriksa Status `Selesai` & Mengunduh Surat Hasil**
  - **Window & Akun:** Window C1 — `rina.kartika@politeknik.ac.id`
  - **URL:** `http://localhost:8000/dosen/minta-surat?tab=selesai`
  - **Aksi:**
    1. Di Window C1, buka `/dosen/minta-surat`: pastikan tiket Case 1 sudah berpindah dari tab `Aktif` ke tab **`Selesai`**.
    2. Klik detail tiket (`/dosen/minta-surat/{id}`), periksa catatan dari Staff TU, pastikan tombol `Batalkan Permintaan` sudah **tidak muncul**, lalu klik tombol **Unduh** (`/dosen/minta-surat/{id}/download`).
  - **Ekspektasi:** File PDF surat hasil yang dikirim Staff TU berhasil terunduh utuh dan dapat dibuka dengan normal.
  > **Catatan Langkah 1.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🔗 CASE 2: Dosen Minta Surat Opsi `Lainnya` → Staff TU *Buat Surat* Resmi (`?from_request`) → TTD Pejabat Sampai Sah

> **Tujuan:** Menguji opsi jenis surat kustom **`Lainnya (Tulis Sendiri)`**, konversi tiket dosen menjadi pengajuan dokumen resmi berjenjang (`?from_request={id}`) lengkap dengan *auto-prefill* data & lampiran PDF, penandatanganan oleh Kajur, hingga sinkronisasi status tiket ke `Selesai` dan pengunduhan surat resmi ber-nomor.

- [ ] **Langkah 2.1 — Dosen Mengajukan Tiket Opsi `Lainnya (Tulis Sendiri)` ke Staff TU Jurusan**
  - **Window & Akun:** Window C1 — `rina.kartika@politeknik.ac.id`
  - **URL:** `http://localhost:8000/dosen/minta-surat/create`
  - **Aksi:**
    1. Pilih **Jenis Surat:** **`Lainnya (Tulis Sendiri)`** → pastikan muncul input baru **Nama Surat Kustom** (`nama_surat_kustom`).
    2. Isi **Nama Surat Kustom:** `"Case 2 - Surat Tugas Juri Lomba Inovasi Nasional"`
    3. Isi **Tujuan Surat:** `"Direktorat Kemahasiswaan Politeknik"`, **Keperluan:** `"Penugasan juri lomba inovasi tingkat nasional"`, **Tanggal Kegiatan** & **Batas Waktu Dibutuhkan** (mis. 5 hari ke depan).
    4. Pilih kartu **`Staff TU Jurusan`** (`Jurusan Teknik Informatika dan Komputer`) dan **Usulan Penandatangan:** **`Kajur`**.
    5. Unggah lampiran PDF yang memiliki penanda Kajur (`storage/templates/template_rekomendasi_lomba_jtik.pdf`), isi catatan `"Mohon diajukan ke tanda tangan resmi Kajur"`, lalu klik **`Kirim Permintaan`**.
  - **Ekspektasi:** Tiket baru **`PMT-2026-xxxx`** berhasil dibuat dengan judul kustom `"Case 2 - Surat Tugas Juri Lomba Inovasi Nasional"` dan berstatus **`Baru`**. *(Catat Kode & ID Tiket Case 2: `________________`)*
  > **Catatan Langkah 2.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 2.2 — Staff TU Jurusan Klik `Buat Surat` (`?from_request={id}`) & Cek *Auto-Prefill***
  - **Window & Akun:** Window B2 — `agus.setiawan@politeknik.ac.id` / `password123` (Admin Jurusan JTIK)
  - **URL:** `http://localhost:8000/staff/permintaan-dosen` → klik tiket Case 2 → klik **`Buat Surat`**
  - **Aksi:**
    1. Buka detail tiket Case 2 di `/staff/permintaan-dosen/{id_case2}`, lalu klik tombol **`Buat Surat`** (mengarah ke `/staff/submissions/create?from_request={id_case2}`).
    2. **Verifikasi seluruh isian *auto-prefill*:**
       - **Atas Nama:** otomatis terpilih **`Dosen`**
       - **Pemohon:** otomatis terisi **`Dr. Rina Kartika, M.Kom.`**
       - **Perihal (`title`):** otomatis terisi **`Case 2 - Surat Tugas Juri Lomba Inovasi Nasional`**
       - **Catatan (`notes`):** otomatis menggabungkan `Tujuan`, `Tanggal Kegiatan`, `Keperluan`, dan `Catatan Pemohon`
       - **Berkas Dokumen:** otomatis memuat lampiran PDF dari tiket dosen (`prefilled_file_path`) tanpa wajib unggah ulang!
    3. Pilih **Jenis Dokumen:** **`Surat Rekomendasi Lomba`** (`REC-LOMBA`), pastikan langkah alur menampilkan **`Kajur` (`Tanda Tangan`)**, centang kotak pernyataan deklarasi kebenaran di bawah, klik **`Ajukan Dokumen`** → di modal konfirmasi klik **`Ya, Ajukan`**.
  - **Ekspektasi:**
    - Redirect ke `/staff/pengajuan-saya/dalam-proses` dengan flash sukses nomor pengajuan **`PGJ-2026-xxxx`**. *(Catat Kode `PGJ` Case 2: `________________`)*
    - Buka kembali `/staff/permintaan-dosen/{id_case2}`: status tiket berubah menjadi **`Diproses`** dan muncul kartu **Surat terkait** dengan tombol **`Buka Pengajuan Resmi`** (`/staff/pengajuan/{docId}`). *(🔍 Titik Amatan: periksa apakah tombol aksi `Kirim Langsung` / `Tolak` disembunyikan saat sudah `Diproses`, atau masih ikut tampil di bawahnya.)*
    - Di Window C1 (`rina.kartika@`), cek ikon/daftar notifikasi (`Dokumen Resmi Dibuat`) dan pastikan kartu tiket di `/dosen/minta-surat` menampilkan badge **`Diproses TU`**.
  > **Catatan Langkah 2.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 2.3 — Kajur JTIK Menandatangani Dokumen Resmi & Cek Sinkronisasi Status Tiket**
  - **Window & Akun:** Window C3 (`dosen@politeknik.ac.id`, PIN `123456`) → Window C1 (`rina.kartika@`) & Window B2 (`agus.setiawan@`)
  - **URL:** `/dosen/perlu-tindakan/tanda-tangan` → `/dosen/minta-surat` → `/verification`
  - **Aksi & Ekspektasi:**
    1. Di **Window C3 (`dosen@politeknik.ac.id` — Kajur JTIK):** buka `/dosen/perlu-tindakan/tanda-tangan`, pastikan `"Case 2 - Surat Tugas Juri Lomba Inovasi Nasional"` langsung muncul (tanpa pemeriksaan ulang TU), klik **Tinjau** → **Tanda Tangani** → konfirmasi pratinjau → masukkan PIN **`123456`**.
    2. **🔍 Titik Amatan Sinkronisasi Status Tiket:** Segera setelah Kajur selesai tanda tangan, **sebelum** membuka halaman detail tiket, cek tabel daftar `/dosen/minta-surat` (Window C1) dan `/staff/permintaan-dosen` (Window B2):
       - *Ekspektasi bisnis ideal:* tiket langsung berpindah ke tab **`Selesai`** di halaman daftar. *(Catat jika di daftar masih tertahan berstatus `Diproses` dan baru berubah menjadi `Selesai` setelah Anda mengeklik masuk ke halaman detail `/dosen/minta-surat/{id_case2}`!)*
    3. Di detail tiket `/dosen/minta-surat/{id_case2}` (Window C1), klik **Unduh** (`/dosen/minta-surat/{id_case2}/download`) → harus mengunduh PDF resmi yang sudah memiliki **Nomor Surat Resmi**, spesimen TTD Kajur, dan QR Code!
    4. Uji Nomor Surat Resmi tersebut di **Window D (`/verification`)** → harus tampil **`Dokumen asli`**.
  > **Catatan Langkah 2.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🔁 CASE 3: Siklus *Tolak Permintaan* → *Ajukan Ulang* (`?reapply`) + *Batalkan Permintaan* Tiket `Baru`

> **Tujuan:** Menguji penolakan/pengalihan tiket oleh Staff TU, fitur **Ajukan Ulang (`?reapply={id}`)** dari sisi Dosen, serta pembatalan mandiri oleh Dosen pada tiket berstatus `Baru` vs tiket yang sudah diproses/selesai.

- [ ] **Langkah 3.1 — Dosen Buat Tiket → Staff TU Klik `Tolak Permintaan`**
  - **Window & Akun:** Window C1 (`rina.kartika@`) → Window B1 (`stafftu@politeknik.ac.id`)
  - **URL:** `/dosen/minta-surat/create` → `/staff/permintaan-dosen`
  - **Aksi:**
    1. Di **Window C1 (`rina.kartika@`)**, buat 1 tiket baru di `/dosen/minta-surat/create`: pilih **`Surat Keterangan Mahasiswa Aktif`**, Tujuan `"Bagian Kepegawaian"`, Keperluan `"Case 3 - Uji Penolakan dan Reapply Tiket"`, Batas Waktu 4 hari ke depan, Unit **`Staff TU Program Studi`** (`Teknik Informatika`), lalu klik **`Kirim Permintaan`**. *(Catat ID/Kode Tiket 3A: `________________`)*
    2. Di **Window B1 (`stafftu@`)**, buka detail tiket 3A di `/staff/permintaan-dosen/{id_3A}`, klik tombol **`Tolak Permintaan`**.
    3. Pada modal *"Tolak Permintaan Surat"*, isi alasan: `"Data nomor SK penugasan belum dicantumkan, silakan lengkapi lalu ajukan ulang."` → klik **`Tolak & Alihkan`**.
  - **Ekspektasi:**
    - Muncul flash sukses **`Permintaan surat berhasil ditolak dan dialihkan.`** dan tiket berpindah ke tab **`Dialihkan`** di `/staff/permintaan-dosen?tab=dialihkan`.
    - *(🔍 Titik Amatan Label UI: periksa kotak alasan berwarna merah di halaman detail `/staff/permintaan-dosen/{id_3A}` — seharusnya menyatakan ditolak/dialihkan oleh Staff TU, catat sebagai Tidak Sesuai apabila judul kotaknya justru bertuliskan `"Permintaan Dibatalkan oleh Dosen Pemohon"`!)*
  > **Catatan Langkah 3.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 3.2 — Dosen Cek Tab `Ditolak` & Klik `Ajukan Ulang` (`?reapply={id}`)**
  - **Window & Akun:** Window C1 — `rina.kartika@politeknik.ac.id`
  - **URL:** `http://localhost:8000/dosen/minta-surat?tab=ditolak`
  - **Aksi:**
    1. Buka tab **`Ditolak`** di `/dosen/minta-surat?tab=ditolak`, pastikan tiket 3A tampil beserta alasan penolakan dari Staff TU di halaman detailnya.
    2. Klik tombol **`Ajukan Ulang`** (mengarah ke `/dosen/minta-surat/create?reapply={id_3A}`).
    3. Periksa seluruh field form: pastikan Jenis Surat, Tujuan, Keperluan, Tanggal, Unit Penangan, dan Usulan Penandatangan **otomatis terisi** dari tiket 3A!
    4. Ubah sedikit Keperluan menjadi `"Case 3B - Hasil Ajukan Ulang (Sudah Dilengkapi SK)"`, lalu klik **`Kirim Permintaan`**.
  - **Ekspektasi:** Terbuat tiket **baru** (`PMT-2026-xxxx` baru, bukan menimpa tiket 3A lama) dengan status **`Baru`** di tab `Aktif`, sementara tiket 3A tetap tersimpan di tab `Ditolak`. *(Catat ID/Kode Tiket 3B: `________________`)*
  > **Catatan Langkah 3.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 3.3 — Dosen Membatalkan Tiket `Baru` (`Batalkan Permintaan`) vs Blokir Batal Tiket `Selesai`/`Diproses`**
  - **Window & Akun:** Window C1 — `rina.kartika@politeknik.ac.id`
  - **URL:** `/dosen/minta-surat/{id_3B}`
  - **Aksi & Ekspektasi:**
    1. Buka detail tiket 3B (`/dosen/minta-surat/{id_3B}`) yang masih berstatus **`Baru`**.
    2. Klik tombol **`Batalkan Permintaan`** dan konfirmasi pembatalan.
    3. **Ekspektasi:** Muncul flash sukses **`Permintaan surat PMT-2026-xxxx berhasil dibatalkan.`** dan tiket keluar dari tab `Aktif`. *(🔍 Titik Amatan UX: periksa ke tab mana tiket yang dibatalkan sendiri oleh dosen ini masuk — apakah punya status `Dibatalkan` tersendiri atau digabung ke tab `Ditolak` / `Dialihkan`.)*
    4. Buka kembali detail tiket Case 1 atau Case 2 yang sudah berstatus **`Selesai`** → pastikan tombol **`Batalkan Permintaan` tidak ada**.
  > **Catatan Langkah 3.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 📝 CASE 4: Staff TU *Ajukan Dokumen Atas Nama* 3 Subjek (`Mahasiswa`, `Dosen`, `Surat internal jurusan`) & `Pengajuan Saya`

> **Tujuan:** Menguji fitur pembuatan pengajuan surat langsung oleh Staff TU untuk ketiga jenis subjek pemohon, pencarian pemohon dinamis (`/staff/submissions/applicants`), pelewatan tahap pemeriksaan TU (`checking_staff`), serta filter di `/staff/pengajuan-saya/dalam-proses`.

- [ ] **Langkah 4.1 — Pengajuan Atas Nama `Mahasiswa` (`stafftu@` — Admin Prodi TI)**
  - **Window & Akun:** Window B1 (`stafftu@politeknik.ac.id`) → cek juga di Window A (`mahasiswa@politeknik.ac.id`)
  - **URL:** `http://localhost:8000/staff/submissions/create`
  - **Aksi:**
    1. Buka menu **Ajukan Dokumen** (`/staff/submissions/create`). *(🔍 Titik Amatan Scope: perhatikan pilihan Jenis Dokumen dan pejabat alur pada akun Admin Prodi TI `stafftu@` — apakah hanya menampilkan lingkup Prodi TI/JTIK yang relevan atau menampilkan prodi lain seperti TMD/TMJ/RKS juga.)*
    2. Pilih **Atas Nama:** **`Mahasiswa`**. Ketik `"Danar"` atau `"4332301001"` pada pencarian Pemohon, lalu pilih **`Danar Mahasiswa`** (`4332301001`).
    3. Pilih **Jenis Dokumen:** **`Surat Pengantar Magang — TI`** (`SP-MAGANG-TI`), isi **Perihal:** `"Case 4A - Pengajuan TU Atas Nama Mahasiswa"`, pastikan builder alur menampilkan **Langkah 1: `Kaprodi` (`Tanda Tangan`)** → **Langkah 2: `Kajur` (`Tanda Tangan`)**.
    4. Unggah `storage/templates/template_pengantar_magang_prodi_TI.pdf`, centang pernyataan deklarasi, klik **`Ajukan Dokumen`** → klik **`Ya, Ajukan`**.
  - **Ekspektasi:**
    - Tersimpan dengan nomor `PGJ-2026-xxxx` dan redirect ke `/staff/pengajuan-saya/dalam-proses` berstatus **`Menunggu TTD`**. *(Catat ID & Kode `PGJ` Case 4A dari link detail `/staff/pengajuan/{id_4A}`: `________________`)*
    - **Penting:** Cek `/staff/queue/needs-review` (`Perlu Diperiksa`) → dokumen Case 4A **TIDAK BOLEH** mampir ke antrean pemeriksaan TU, melainkan langsung muncul di antrean TTD Kaprodi TI (`verifikator@` — `/dosen/perlu-tindakan/tanda-tangan`)!
    - Cek di **Window A (`mahasiswa@`)** pada `/my-documents/in-progress`: pastikan `"Case 4A - Pengajuan TU Atas Nama Mahasiswa"` juga terlihat oleh mahasiswa yang bersangkutan.
  > **Catatan Langkah 4.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 4.2 — Pengajuan Atas Nama `Dosen` (`stafftu@`)**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id`
  - **URL:** `http://localhost:8000/staff/submissions/create`
  - **Aksi:**
    1. Pilih **Atas Nama:** **`Dosen`**. Ketik `"Budi Santoso"` di pencarian Pemohon, lalu pilih **`Dr. Budi Santoso, M.T.`**
    2. Pilih **Jenis Dokumen:** **`Surat Rekomendasi Lomba`** (`REC-LOMBA`), isi **Perihal:** `"Case 4B - Pengajuan TU Atas Nama Dosen"`, pastikan alur **`Kajur` (`Tanda Tangan`)**.
    3. Unggah `storage/templates/template_rekomendasi_lomba_jtik.pdf`, centang deklarasi, klik **`Ajukan Dokumen`** → **`Ya, Ajukan`**.
  - **Ekspektasi:** Tersimpan dengan kode `PGJ-2026-xxxx` di `/staff/pengajuan-saya/dalam-proses` dan langsung masuk ke antrean TTD Kajur (`dosen@`). *(Catat ID & Kode `PGJ` Case 4B: `________________`)*
  > **Catatan Langkah 4.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 4.3 — Pengajuan `Surat internal jurusan` Multi-Tahap (`Sekjur [ACC]` → `Kajur [TTD]`) & Uji Filter `Atas Nama`**
  - **Window & Akun:** Window B2 (`agus.setiawan@politeknik.ac.id`) & Window B1 (`stafftu@`)
  - **URL:** `/staff/submissions/create` → `/staff/pengajuan-saya/dalam-proses`
  - **Aksi:**
    1. Di **Window B2 (`agus.setiawan@` — Admin Jurusan JTIK)**, buka `/staff/submissions/create`, pilih **Atas Nama:** **`Surat internal jurusan`** (pastikan field pencarian pemohon otomatis tersembunyi).
    2. Pilih **Jenis Dokumen:** **`Surat Keterangan Mahasiswa Aktif`** (atau `Surat Rekomendasi Lomba`), isi **Perihal:** `"Case 4C - Edaran Internal Jurusan JTIK"`.
    3. Pada **Builder Alur Persetujuan**, atur menjadi **2 langkah**:
       - Langkah 1: **`Sekretaris Jurusan`** — tindakan **`ACC` (Verifikasi)**
       - Langkah 2: **`Kajur`** — tindakan **`Tanda Tangan`**
    4. Unggah `storage/templates/template_surat_aktif_jtik.pdf` (cukup berpenanda `{{ttd_kajur}}` karena Langkah 1 hanya ACC), centang deklarasi, klik **`Ajukan Dokumen`** → **`Ya, Ajukan`**. *(Catat ID & Kode `PGJ` Case 4C: `________________`)*
    5. Di `/staff/pengajuan-saya/dalam-proses` (baik di Window B1 maupun B2): uji filter dropdown **`Atas Nama`** (`Semua`, `Internal`, `Mahasiswa`, `Dosen`) serta input pencarian judul/`PGJ-`.
  - **Ekspektasi:**
    - `"Case 4C"` berstatus **`Menunggu Verifikasi`** di `/staff/pengajuan-saya/dalam-proses` milik `agus.setiawan@`, **tidak** terlihat di `Pengajuan Saya` milik `stafftu@`, dan langsung masuk ke tab **ACC** milik Sekjur (`hendra.wijaya@` — `/dosen/perlu-tindakan/acc`).
    - Filter `Atas Nama` menyaring daftar secara akurat sesuai kategori subjeknya.
  > **Catatan Langkah 4.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🛑 CASE 5: *Tarik Pengajuan* (`/tarik` Sebelum vs Sesudah TTD Pertama) & Siklus *Perlu Revisi* → *Ajukan Ulang* (`?from`)

> **Tujuan:** Menguji aturan bisnis krusial pada `Pengajuan Saya`: dokumen **masih boleh ditarik** meskipun sudah di-ACC selama belum ada tanda tangan pertama, **wajib terblokir** begitu tanda tangan pertama sudah dibubuhkan, serta siklus perbaikan dokumen yang ditolak/diminta revisi oleh pejabat (`?from={id}`).

- [ ] **Langkah 5.1 — Sekjur Melakukan `ACC` pada Case 4C → Staff TU Menarik Pengajuan (`Masih Diizinkan Sebelum TTD Pertama`)**
  - **Window & Akun:** Window C3 (`hendra.wijaya@politeknik.ac.id` — Sekjur JTIK) → Window B2 (`agus.setiawan@`)
  - **URL:** `/dosen/perlu-tindakan/acc` → `/staff/pengajuan/{id_4C}`
  - **Aksi:**
    1. Di **Window C3 (`hendra.wijaya@`)**, buka `/dosen/perlu-tindakan/acc`, tinjau `"Case 4C - Edaran Internal Jurusan JTIK"`, lalu klik **Setujui (ACC)** dengan PIN **`123456`**. Pastikan dokumen kini bergeser menunggu TTD Kajur (`dosen@`).
    2. Di **Window B2 (`agus.setiawan@`)**, buka halaman detail `/staff/pengajuan/{id_4C}`.
    3. Klik tombol **`Tarik Pengajuan`**, isi alasan penarikan: `"Jadwal rapat internal diundur minggu depan"`, lalu konfirmasi penarikan.
  - **Ekspektasi:**
    - Penarikan **BERHASIL** (flash **`Pengajuan berhasil ditarik.`**) dan redirect ke tab **`Ditarik`** (`/staff/pengajuan-saya/ditarik`)!
    - Di `/staff/pengajuan-saya/ditarik`, pastikan alasan penarikan tercatat dan tersedia tombol **`Ajukan Ulang`**.
    - Cek antrean TTD Kajur (`dosen@` di `/dosen/perlu-tindakan/tanda-tangan`): dokumen Case 4C **harus hilang** dari antrean Kajur!
  > **Catatan Langkah 5.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 5.2 — Kaprodi `Tanda Tangani` Tahap 1 Case 4A → Staff TU Mencoba Menarik (`Wajib Diblokir Setelah TTD Pertama!`) → Kajur Selesaikan**
  - **Window & Akun:** Window C2 (`verifikator@` — Kaprodi TI) → Window B1 (`stafftu@`) → Window C3 (`dosen@` — Kajur JTIK)
  - **URL:** `/dosen/perlu-tindakan/tanda-tangan` → `/staff/pengajuan/{id_4A}`
  - **Aksi & Ekspektasi:**
    1. Di **Window C2 (`verifikator@`)**, buka `/dosen/perlu-tindakan/tanda-tangan`, tinjau `"Case 4A - Pengajuan TU Atas Nama Mahasiswa"`, lalu **Tanda Tangani** tahap 1 dengan PIN **`123456`**. (Dokumen kini masih `dalam_proses` menunggu tahap 2 Kajur, tetapi sudah memiliki 1 tanda tangan sah!).
    2. Di **Window B1 (`stafftu@`)**, buka detail `/staff/pengajuan/{id_4A}` dan coba klik **`Tarik Pengajuan`**.
    3. **Ekspektasi:** Penarikan **HARUS DIBLOKIR** dengan peringatan **`Dokumen sudah ditandatangani oleh ... dan tidak dapat ditarik.`** (textarea alasan disembunyikan / submit ditolak)!
    4. Sekarang login ke **Window C3 (`dosen@` — Kajur JTIK)** di `/dosen/perlu-tindakan/tanda-tangan`, tanda tangani tahap akhir `"Case 4A"` dengan PIN **`123456`**.
    5. Kembali ke **Window B1 (`stafftu@`)**: pastikan `"Case 4A"` kini berpindah ke `/staff/pengajuan-saya/selesai` lengkap dengan Nomor Surat Resmi serta tombol **Unduh** dan **Verifikasi**.
  > **Catatan Langkah 5.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 5.3 — Pejabat Meminta Revisi pada Case 4B → Masuk `/staff/pengajuan-saya/perlu-revisi` → Staff TU Klik `Perbaiki dan Ajukan Ulang` (`?from={id}`)**
  - **Window & Akun:** Window C3 (`dosen@` — Kajur JTIK) → Window B1 (`stafftu@`)
  - **URL:** `/dosen/perlu-tindakan/tanda-tangan` → `/staff/pengajuan-saya/perlu-revisi`
  - **Aksi:**
    1. Di **Window C3 (`dosen@` — Kajur JTIK)**, buka detail `"Case 4B - Pengajuan TU Atas Nama Dosen"` di `/dosen/perlu-tindakan/tanda-tangan`.
    2. Klik **`Minta Revisi`** *(atau `Tolak` jika menguji penolakan)*, isi alasan `"Nama kegiatan pada paragraf kedua kurang tepat, mohon diperbaiki"`, lalu konfirmasi.
    3. Di **Window B1 (`stafftu@`)**, buka menu **Pengajuan Saya → Perlu Revisi** (`/staff/pengajuan-saya/perlu-revisi`). Pastikan `"Case 4B"` tampil beserta catatan alasan dari Kajur.
    4. Klik tombol **`Perbaiki dan Ajukan Ulang`** (`/staff/submissions/create?from={id_4B}`).
    5. Periksa bahwa **Perihal**, **Jenis Dokumen**, **Atas Nama (`Dosen`)**, **Pemohon (`Dr. Budi Santoso, M.T.`)**, **Catatan**, dan **Langkah Alur** otomatis terisi kembali! Ubah Perihal menjadi `"Case 4B (Revisi) - Pengajuan TU Atas Nama Dosen"`, unggah ulang `storage/templates/template_rekomendasi_lomba_jtik.pdf`, centang deklarasi, lalu ajukan.
  - **Ekspektasi:** Pengajuan baru `PGJ-2026-xxxx` berhasil dibuat dan kembali masuk ke `/staff/pengajuan-saya/dalam-proses` serta antrean Kajur. *(🔍 Titik Amatan: perhatikan bahwa mekanisme `?from={id}` membuat nomor `PGJ` baru sementara kartu lama tetap tercatat sebagai histori di `perlu-revisi` — catat jika ada perilaku UI yang membingungkan.)*
  > **Catatan Langkah 5.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 📦 CASE 6: *Pengajuan Massal (Batch)* (`/staff/batch` → `/staff/batch/result`)

> **Tujuan:** Menguji pengajuan banyak dokumen mahasiswa sekaligus menggunakan pencocokan otomatis format nama berkas **`{NIM}_{Nama}.pdf`** dikombinasikan dengan pemilihan pemohon manual, validasi penanda PDF massal, hingga halaman ringkasan hasil batch.

- [ ] **Langkah 6.1 — Pilih Jenis Dokumen, Unggah 3 PDF (`2 Auto-Match + 1 Pilih Manual`), & Jalankan Validasi Batch**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id`
  - **URL:** `http://localhost:8000/staff/batch`
  - **Aksi:**
    1. Buka menu **Pengajuan Massal** (`/staff/batch`).
    2. Pilih **Jenis Dokumen:** **`Surat Pengantar Magang — TI`** (`SP-MAGANG-TI`). Periksa langkah alur default yang muncul (`Kaprodi` → `Kajur`).
    3. Unggah 3 berkas sekaligus dari folder `Downloads\uji-batch\` yang disiapkan di awal:
       - `4332301001_Danar_Mahasiswa.pdf` *(harus otomatis mengenali `Danar Mahasiswa - 4332301001`)*
       - `4332301101_Ahmad_Fauzi.pdf` *(harus otomatis mengenali `Ahmad Fauzi - 4332301101`)*
       - `berkas_manual_dewi.pdf` *(awalnya meminta perhatian karena nama bebas → klik tombol **`Pilih pemohon`** pada baris tersebut, cari & pilih **`Dewi Lestari`** `4332301102`)*
    4. Pastikan ketiga baris berkas kini berstatus siap, lalu klik tombol **`Ajukan 3 Dokumen`** (`#btnBatchSubmit`).
  - **Ekspektasi & 🔍 Titik Amatan Rawan Bug (WAJIB DICEK!):**
    - **Ekspektasi bisnis ideal:** Ketiga berkas lolos pemeriksaan `/staff/batch/validate` & `/staff/batch/upload`, lalu halaman berpindah ke `/staff/batch/result` menampilkan kode `BATCH-2026xxxx-xxxxxx` dan 3 nomor `PGJ-2026-xxxx` baru!
    - **🔍 Titik Amatan Kritis:** Amati respons saat klik `Ajukan 3 Dokumen` menggunakan alur **`Kaprodi` / `Kajur`**! Apabila muncul error validasi 422 berbunyi *`"pejabat aktif Kaprodi/Kajur tidak tersedia pada unit mahasiswa"`*, **catat langsung sebagai `[ ] Tidak Sesuai` (Bug Resolusi Unit Jabatan di Batch)**!
    - *Langkah lanjut jika tertahan bug Kaprodi/Kajur di atas agar halaman `/staff/batch/result` tetap teruji:* pada Builder Alur di `/staff/batch`, ubah langkah alur menjadi 1 langkah **`Sekretaris Jurusan`** (`ACC` — karena tidak butuh `{{ttd_sekjur}}`), lalu klik **`Ajukan 3 Dokumen`** sekali lagi untuk memverifikasi transaksi penyimpanan batch dan halaman `/staff/batch/result`!
  > **Catatan Langkah 6.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 6.2 — Verifikasi Halaman `/staff/batch/result` & Antrean Hilir**
  - **Window & Akun:** Window B1 (`stafftu@`) & Window Pejabat Tahap 1
  - **URL:** `http://localhost:8000/staff/batch/result` → `/staff/pengajuan-saya/dalam-proses`
  - **Aksi & Ekspektasi:**
    1. Di halaman `/staff/batch/result` (bila Langkah 6.1 lolos ke result): pastikan tampil **Batch ID** (`BATCH-...`), nama jenis dokumen, jumlah total (`3 dokumen`), dan daftar ketiga mahasiswa (`Danar Mahasiswa`, `Ahmad Fauzi`, `Dewi Lestari`) masing-masing dengan kode `PGJ-2026-xxxx` unik.
    2. Buka `/staff/pengajuan-saya/dalam-proses`: pastikan ketiga pengajuan hasil batch muncul di daftar milik `stafftu@` dan langsung masuk ke antrean pejabat langkah ke-1 (tanpa mampir ke `/staff/queue/needs-review`).
  > **Catatan Langkah 6.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🗂️ CASE 7: *Arsip Surat + Drawer Detail* (`/staff/archive`) & *Riwayat/Log Aktivitas 4 Tab* (`/staff/logs`)

> **Tujuan:** Memastikan seluruh jejak dokumen selesai maupun dibatalkan/ditarik terekam di buku besar **Arsip Surat** lengkap dengan panel *drawer* samping, serta seluruh aktivitas terekam di **Riwayat dan Log** Staff TU.

- [ ] **Langkah 7.1 — Uji Halaman Arsip Surat, Filter, & Panel Drawer Kanan (`/staff/archive`)**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id`
  - **URL:** `http://localhost:8000/staff/archive` *(juga uji alias `/staff/arsip-surat`)*
  - **Aksi:**
    1. Buka `/staff/archive`: periksa 4 kartu metrik (`TOTAL SURAT`, `BULAN INI`, `MENUNGGU TTD`, `DIBATALKAN`) dan ke-4 tab (`Semua`, `Menunggu TTD`, `Selesai`, `Dibatalkan`).
    2. Klik tab **`Selesai`**, cari `"Case 4A"` (atau `"Case 2"`), lalu klik barisnya untuk membuka **Drawer Detail Surat** di sisi kanan (`/staff/archive/{id}/drawer`).
    3. Di dalam Drawer surat `Selesai`: cek **Nomor Surat Resmi**, tombol **`Salin Nomor`**, metadata (`Perihal`, `Pemohon`, `Prodi`), timeline `Rantai pengesahan`, tombol **`Unduh Dokumen Sah`**, dan tombol **`Verifikasi Dokumen`**.
    4. Klik tab **`Dibatalkan`**, cari `"Case 4C - Edaran Internal Jurusan JTIK"` (yang ditarik pada Langkah 5.1), klik barisnya → pastikan Drawer menampilkan kotak **`Alasan pembatalan`** beserta nama penarik & tanggalnya!
    5. Uji filter **Tahun** (`2026`, `2025`, `Semua`), **Jenis Dokumen**, **Prodi**, dan kolom pencarian. *(🔍 Titik Amatan: cek juga apakah pill `Tanggal: Semua` dapat diklik atau hanya elemen statis.)*
  - **Ekspektasi:** Drawer memuat detail JSON dengan mulus tanpa reload halaman, tombol unduh & verifikasi berfungsi, dan status surat selesai vs dibatalkan/ditarik terpisah akurat.
  > **Catatan Langkah 7.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 7.2 — Uji 4 Tab Utama, Sub-Filter, & Modal Detail di `/staff/logs`**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id`
  - **URL:** `http://localhost:8000/staff/logs`
  - **Aksi & Ekspektasi:**
    1. **Tab 1 — `Log Aktivitas` (`/staff/logs?tab=aktivitas`):** klik kelima sub-pill secara berurutan (`Semua`, `Pemeriksaan`, `Pengajuan`, `Nomor`, `Alur`) → pastikan angka badge sesuai dan aktivitas pengajuan/penarikan dari Case 4–5 muncul.
    2. **Tab 2 — `Log Alur` (`/staff/logs?tab=alur`):** cek sub-pill `Per Dokumen` dan `Alur Default`.
    3. **Tab 3 — `Dokumen Langsung ke Dosen` (`/staff/logs?tab=dosen`):** cek pencatatan aktivitas tiket dosen dari Case 1–3 (`Buat`, `Kirim Langsung`, `Batal`, dan `Tolak`). *(🔍 Titik Amatan: periksa apakah aksi **Tolak Permintaan** dari Langkah 3.1 ikut muncul di tab ini atau justru terlewat dari filter query!)*
    4. **Tab 4 — `Pengaturan` (`/staff/logs?tab=pengaturan`):** pastikan menampilkan log perubahan PIN/TTD/template (dari pengujian modul sebelumnya).
    5. Uji filter **Periode** (`7 Hari Terakhir`, `30 Hari Terakhir`, `Semua Waktu`), dropdown **Pelaku**, dan kolom pencarian `q`.
    6. Klik tombol **`Lihat →`** pada salah satu baris log → pastikan modal detail log menampilkan `Waktu Kejadian`, `Pelaku Tindakan`, `Aktivitas / Aksi`, `Alamat IP`, serta tombol **`Buka Dokumen`** (jika terkait dokumen).
  > **Catatan Langkah 7.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🚫 CASE 8: *Negative Case* — Validasi Form *Minta Surat Dosen* & Aksi *Permintaan Dosen TU*

> **Tujuan:** Memastikan input tidak valid pada form permintaan surat dosen maupun modal pemrosesan tiket di Staff TU tertolak dengan pesan yang jelas.

- [ ] **Langkah 8.1 — Uji Negatif Form `/dosen/minta-surat/create` (Field Kosong, Tanggal Lampau, & Lampiran Salah)**
  - **Window & Akun:** Window C1 — `rina.kartika@politeknik.ac.id`
  - **URL:** `http://localhost:8000/dosen/minta-surat/create`
  - **Aksi & Ekspektasi:**
    1. **Opsi `Lainnya` tanpa nama kustom:** Pilih `Lainnya (Tulis Sendiri)`, biarkan **Nama Surat Kustom** kosong, isi field lain, lalu klik `Kirim Permintaan` → harus ditolak (`Nama surat kustom wajib diisi jika memilih opsi Lainnya.`).
    2. **Batas Waktu Dibutuhkan masa lampau:** Pilih tanggal **kemarin** (sebelum hari ini) pada `Batas Waktu Dibutuhkan` (`needed_by`) → klik `Kirim Permintaan` → harus ditolak (`Batas waktu tidak boleh sebelum hari ini...`).
    3. **Lampiran format terlarang / > 5 berkas / > 10 MB:**
       - Pilih file gambar `.png`/`.jpg` (`contoh-tanda-tangan-resmi.png`) pada input lampiran → harus ditolak dengan pesan **`Hanya PDF, Word, atau Excel yang diperbolehkan.`**
       - Pilih **6 file PDF** sekaligus → harus ditolak dengan pesan **`Maksimal 5 berkas lampiran yang diperbolehkan.`**
       - Pilih file > 10 MB (bila ada) → harus ditolak (`melebihi batas 10 MB`).
  > **Catatan Langkah 8.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 8.2 — Uji Negatif Modal `Kirim Langsung` & `Tolak Permintaan` di Staff TU**
  - **Window & Akun:** Window C1 (`rina.kartika@` buat 1 tiket uji cepat bila belum ada tiket aktif) → Window B1 (`stafftu@`)
  - **URL:** `/staff/permintaan-dosen/{id}`
  - **Aksi & Ekspektasi:**
    1. Buka 1 tiket aktif di `/staff/permintaan-dosen/{id}`: klik **`Kirim Langsung ke Dosen`**, centang kotak persetujuan **tanpa memilih file apa pun** lalu klik **`Kirim ke Dosen`** → server harus menolak dengan flash **`Berkas surat hasil wajib diunggah sebelum dikirim ke dosen.`**
    2. Buka kembali modal `Kirim Langsung ke Dosen`, paksa pilih file `.png` atau `.xlsx` → server harus menolak (`Format berkas surat hasil harus berupa PDF, DOC, atau DOCX.`).
    3. Klik **`Tolak Permintaan`**, isi kotak alasan hanya dengan spasi (`"   "`) atau kosongkan → klik **`Tolak & Alihkan`** → harus ditolak (`Alasan penolakan wajib diisi.`).
  > **Catatan Langkah 8.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## ❌ CASE 9: *Negative Case* — Validasi *Ajukan Dokumen Staff TU* & *Tarik Pengajuan*

> **Tujuan:** Menguji aturan validasi form `/staff/submissions/create` (termasuk builder alur dan pengecekan penanda PDF!) serta validasi alasan pada penarikan pengajuan.

- [ ] **Langkah 9.1 — Uji Negatif Field, Builder Alur, & Berkas/Penanda di `/staff/submissions/create`**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id`
  - **URL:** `http://localhost:8000/staff/submissions/create`
  - **Aksi & Ekspektasi:**
    1. **Submit kosong & tanpa deklarasi:** Kosongkan Perihal, biarkan Pemohon kosong (mode `Mahasiswa`), jangan pilih PDF, jangan centang deklarasi → klik **`Ajukan Dokumen`** → pastikan tertahan dengan pesan error yang jelas (`Perihal wajib diisi`, `Pemohon wajib dipilih`, `Harap unggah dokumen terlebih dahulu`, deklarasi wajib dicentang).
    2. **Aturan Builder Alur:**
       - Ubah seluruh langkah di alur menjadi **`ACC`** saja (tanpa satu pun langkah `Tanda Tangan`) → coba ajukan → harus ditolak (**`Tambahkan minimal 1 langkah Tanda Tangan.`**).
       - Tambahkan jabatan yang sama 2 kali dalam satu alur (mis. `Kajur` di Langkah 1 dan `Kajur` lagi di Langkah 2) → harus ditolak (**`Satu jabatan hanya boleh muncul sekali dalam alur.`**).
    3. **File bukan PDF:** Pilih file `.png` (`contoh-tanda-tangan-resmi.png`) → harus ditolak (`Ekstensi file harus .pdf.` / bukan PDF).
    4. **🔍 Titik Amatan Kritis — Unggah PDF Tanpa Penanda Surat Resmi:** Pilih jenis `Surat Pengantar Magang — TI` (wajib penanda `{{nomor_surat}}`, `{{ttd_kaprodi}}`, `{{ttd_kajur}}`), lalu unggah `storage/templates/template_bebas_pustaka_mandiri.pdf` (yang **TIDAK** memiliki penanda tersebut!):
       - *Ekspektasi bisnis ideal:* Sistem memindai isi PDF secara nyata seperti pada form Mahasiswa/Batch dan **menolak** berkas karena penanda tidak lengkap!
       - *(Catat sebagai `[ ] Tidak Sesuai` apabila UI justru langsung menampilkan badge hijau palsu `"Penanda sistem ditemukan"` tanpa memindai isi PDF dan meloloskan berkas ke antrean pejabat!)*
  > **Catatan Langkah 9.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 9.2 — Uji Negatif `Tarik Pengajuan` Tanpa Alasan**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id`
  - **URL:** Buka salah satu pengajuan yang masih berstatus `dalam_proses` dan belum ditandatangani di `/staff/pengajuan/{id}`
  - **Aksi & Ekspektasi:** Klik **`Tarik Pengajuan`**, kosongkan alasan (atau isi spasi saja), lalu submit → harus ditolak dengan pesan **`Alasan penarikan wajib diisi.`** dan status dokumen tetap `dalam_proses`.
  > **Catatan Langkah 9.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## ⚠️ CASE 10: *Negative Case* — Validasi *Pengajuan Massal (Batch)* & Sesi `/staff/batch/result`

> **Tujuan:** Memastikan Pengajuan Massal menerapkan prinsip **all-or-nothing** (1 berkas cacat menahan seluruh batch), menolak format nama salah / NIM fiktif / NIM luar unit / PDF tanpa penanda, serta melindungi `/staff/batch/result` saat diakses tanpa sesi.

- [ ] **Langkah 10.1 — Uji Campuran Berkas Valid + Bermasalah di `/staff/batch` (*All-or-Nothing*)**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id` (Admin Prodi TI)
  - **URL:** `http://localhost:8000/staff/batch`
  - **Aksi & Ekspektasi:** Pilih Jenis Dokumen `Surat Pengantar Magang — TI`, lalu unggah berkas-berkas dari `Downloads\uji-batch\` berikut sekaligus:
    1. **`4332301001_Danar_Mahasiswa.pdf`** (Valid)
    2. **`nama_salah_tanpa_nim.pdf`** (Format nama salah tanpa pilih manual) → harus ditandai bermasalah: **`Gunakan format NIM_Nama.pdf yang cocok, atau pilih pemohon secara manual.`**
    3. **`9999999999_Mahasiswa_Fiktif.pdf`** (NIM tidak terdaftar) → harus ditandai error **`Mahasiswa tidak ditemukan dalam cakupan unit Anda.`**
    4. **`202420101_Mahasiswa_Mesin.pdf`** (NIM mahasiswa Jurusan Teknik Mesin `D3-TM`, di luar unit TI/JTIK!) → **🔍 Titik Amatan Scope:** periksa apakah sistem **menolak** mahasiswa Teknik Mesin ini saat diunggah oleh Admin Prodi TI (`Mahasiswa tidak ditemukan dalam cakupan unit Anda`), atau justru lolos karena query tidak memfilter unit!
    5. **`4332301103_Rizki_Pratama.pdf`** (Hasil salinan `template_bebas_pustaka_mandiri.pdf` yang **tidak** punya `{{nomor_surat}}` / `{{ttd_kaprodi}}`) → harus ditolak karena **penanda dokumen tidak lengkap**!
    6. **File non-PDF** (mis. `.png`) → harus langsung ditolak.
    - **Ekspektasi All-or-Nothing:** Selama masih ada minimal 1 baris bermasalah di daftar, tombol **`Ajukan Dokumen` harus tetap terkunci (`disabled`)** dan tidak ada satu pun dokumen (termasuk milik Danar yang valid) yang terbuat setengah-setengah! Uji klik tombol hapus per baris / **`Hapus semua`** untuk membersihkan daftar.
  > **Catatan Langkah 10.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 10.2 — Uji Akses Langsung / *Refresh* `/staff/batch/result` Tanpa Sesi Batch**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id`
  - **URL:** `http://localhost:8000/staff/batch/result`
  - **Aksi & Ekspektasi:** Ketik langsung `http://localhost:8000/staff/batch/result` di address bar (atau tekan `F5` *refresh* setelah melihat hasil batch) → sistem harus mengalihkan kembali ke `/staff/batch` dengan flash error **`Hasil pengajuan massal tidak ditemukan. Silakan ajukan dokumen terlebih dahulu.`**
  > **Catatan Langkah 10.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🛡️ CASE 11: *Security Case* — Isolasi IDOR Antar-Dosen, Antar-Staff TU, Lintas-Jurusan (`tu.jtm@`), & *Cross-Role Guard*

> **Tujuan:** Memastikan isolasi ketat pada data kepemilikan pengguna, menguji kebocoran data lintas jurusan pada menu-menu Staff TU, dan memastikan proteksi rute lintas peran.

- [ ] **Langkah 11.1 — Uji IDOR Tiket `Minta Surat` Antar-Dosen (`budi.santoso@` Mengakses Tiket `rina.kartika@`)**
  - **Window & Akun:** Window C3 — login sebagai `budi.santoso@politeknik.ac.id` / `password123`
  - **URL:** Gunakan `{id_case1}` dan `{id_case2}` milik `rina.kartika@politeknik.ac.id`
  - **Aksi & Ekspektasi:**
    1. Buka `/dosen/minta-surat` → pastikan tiket-tiket `PMT-2026-xxxx` milik `Dr. Rina Kartika` **TIDAK muncul** di daftar `Dr. Budi Santoso`.
    2. Ketik langsung di address bar:
       - `http://localhost:8000/dosen/minta-surat/{id_case1}` → harus ditolak (**`Akses Ditolak: Anda tidak memiliki hak akses untuk melihat rincian permohonan surat ini.`**) dan redirect ke `/dosen/minta-surat`.
       - `http://localhost:8000/dosen/minta-surat/{id_case1}/download` → harus ditolak (**`Akses Ditolak.`**), file tidak boleh terunduh!
       - `http://localhost:8000/dosen/minta-surat/create?reapply={id_case1}` → form harus tetap kosong (data milik Rina Kartika tidak boleh ter-prefill ke akun Budi Santoso!).
  > **Catatan Langkah 11.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 11.2 — Uji IDOR `Pengajuan Saya` Antar-Staff TU (`agus.setiawan@` Mengakses Pengajuan `stafftu@`)**
  - **Window & Akun:** Window B2 — `agus.setiawan@politeknik.ac.id`
  - **URL:** Gunakan `{id_4A}` (pengajuan yang dibuat oleh `stafftu@` di Langkah 4.1)
  - **Aksi & Ekspektasi:**
    1. Di Window B2 (`agus.setiawan@`), buka `/staff/pengajuan-saya/selesai` dan `/staff/pengajuan-saya/dalam-proses` → pastikan pengajuan buatan `stafftu@` tidak tercampur di sini.
    2. Tembak langsung di address bar `http://localhost:8000/staff/pengajuan/{id_4A}` → harus **ditolak** dengan flash **`Pengajuan tidak ditemukan.`** dan dialihkan ke `/staff/pengajuan-saya/dalam-proses`.
  > **Catatan Langkah 11.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 11.3 — Uji Isolasi Data Lintas-Jurusan pada Menu Staff TU (`tu.jtm@politeknik.ac.id` — Teknik Mesin)**
  - **Window & Akun:** Window B2 — logout dari `agus.setiawan@`, lalu login sebagai **`tu.jtm@politeknik.ac.id`** / `password123` (Staff TU Jurusan Teknik Mesin)
  - **URL:** `/staff/permintaan-dosen` · `/staff/archive` · `/staff/logs` · `/documents/download/{id_4A}`
  - **Aksi & 🔍 Titik Amatan Rawan Kebocoran Lintas-Jurusan:**
    1. Buka `/staff/permintaan-dosen`: periksa apakah tiket `PMT-2026-xxxx` milik dosen **JTIK** (`Dr. Rina Kartika`) tersembunyi dari Staff TU **Teknik Mesin**, atau justru **bocor tampil dan bisa dibuka/diproses** oleh `tu.jtm@`!
    2. Buka `/staff/archive`: periksa apakah arsip surat milik mahasiswa/dosen **JTIK** (`Case 2`, `Case 4A`, `Case 4C`) tersembunyi dari `tu.jtm@`, atau tampil lintas jurusan!
    3. Dari akun `tu.jtm@`, tembak langsung unduhan surat JTIK: `http://localhost:8000/documents/download/{id_4A}` → **wajib ditolak** (akses berkas lintas jurusan diblokir).
    4. Buka `/staff/logs`: periksa apakah log aktivitas JTIK ikut terlihat oleh Staff TU Teknik Mesin.
  - **Ekspektasi Bisnis Ideal:** Staff TU Jurusan Teknik Mesin (`tu.jtm@`) hanya boleh melihat tiket permintaan dosen, arsip surat, berkas unduhan, dan log yang berada dalam cakupan **Jurusan Teknik Mesin** saja. *(Catat setiap menu yang menampilkan data JTIK ke akun `tu.jtm@` sebagai temuan isolasi unit!)*
  > **Catatan Langkah 11.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 11.4 — Uji *Cross-Role Route Guard* (`Mahasiswa`, `Dosen`, `Staff TU`)**
  - **Window & Akun:** Window A (`mahasiswa@`), Window C1 (`rina.kartika@`), Window B1 (`stafftu@`)
  - **Aksi & Ekspektasi:**
    1. **Window A (`mahasiswa@`):** akses langsung `/staff/permintaan-dosen`, `/staff/submissions/create`, `/staff/pengajuan-saya/dalam-proses`, `/staff/batch`, `/staff/archive`, `/staff/logs`, dan `/dosen/minta-surat` → seluruhnya **wajib ditolak/dialihkan** ke `/dashboard`.
    2. **Window C1 (`rina.kartika@` — Dosen):** akses langsung `/staff/permintaan-dosen`, `/staff/submissions/create`, `/staff/batch`, `/staff/archive`, dan `/staff/logs` → seluruhnya **wajib ditolak/dialihkan** ke `/dosen/beranda`.
    3. **Window B1 (`stafftu@` — Staff TU):** akses langsung `/dosen/minta-surat` dan `/dosen/minta-surat/create` → **wajib ditolak/dialihkan** ke beranda Staff TU.
  > **Catatan Langkah 11.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 📊 Scorecard per Case

- **Case 1 (Dosen Minta Surat → Kirim Langsung):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 2 (Minta Surat `Lainnya` → `?from_request` Resmi → TTD Kajur):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 3 (`Tolak` → `Ajukan Ulang` `?reapply` + `Batalkan` Tiket Baru):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 4 (Ajukan Dokumen Atas Nama 3 Subjek & Filter):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 5 (`Tarik Pengajuan` Sebelum/Sesudah TTD & `Perlu Revisi` `?from`):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 6 (Pengajuan Massal / Batch & `/staff/batch/result`):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 7 (Arsip Surat + Drawer & Riwayat/Log 4 Tab):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 8 (Negative Form Minta Surat & Aksi Tiket TU):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 9 (Negative Ajukan Dokumen TU & Tarik Tanpa Alasan):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 10 (Negative Batch All-or-Nothing & Refresh Result):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 11 (Security IDOR Lintas-Dosen/TU, Lintas-Jurusan, & Route Guard):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`

---

## 🏁 Rekap Akhir Modul 5

- **Status Keseluruhan Modul 5:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Ringkasan yang Sesuai:**
  - ...
- **Daftar Temuan / Bug untuk Diperbaiki (copy dari catatan langkah di atas):**
  1. `[Langkah X.Y - URL]` ...
  2. `[Langkah X.Y - URL]` ...
  3. `[Langkah X.Y - URL]` ...
