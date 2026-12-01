# 🔄 MODUL 2: Runbook E2E Testing — Alur Inti Surat Resmi Pejabat

Dokumen ini adalah panduan **klik-per-klik berurutan** khusus untuk menguji **Modul 2** (alur pengajuan surat resmi pejabat dari hulu ke hilir).
- **Semua Case menggunakan pengajuan dokumen baru via UI** (data bawaan database `PGJ-2026-0142`, `0153`, `0188`, `0232`, dll. tidak disentuh).
- **Setiap langkah berdiri sendiri (self-contained):** selalu mencantumkan **Window & Akun Login**, **URL**, **Aksi Detail**, **Ekspektasi**, dan **kolom Catatan** langsung di bawah langkahnya.

---

## ⚙️ Persiapan 1 Menit Sebelum Mulai

1. Pastikan server berjalan:
   ```bash
   php -S localhost:8000 -t public
   ```
2. Siapkan **4 Window/Profil Browser terpisah** (Normal, Incognito, Profil ke-2, Edge) agar tidak bolak-balik login/logout:

| Window | Peran | Email Login | Password | PIN | Catatan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Window A** | **Mahasiswa (TI)** | `mahasiswa@politeknik.ac.id` *(atau NIM `4332301001`)* | `password123` | `123456` | Pengaju dokumen baru & unggah revisi |
| **Window B1** | **Staff TU Prodi TI** | `stafftu@politeknik.ac.id` | `password123` | — | Memeriksa jenis `scope=prodi`: **`SP-MAGANG-TI`**, **`ACC-MBKM`** |
| **Window B2** | **Staff TU Jurusan JTIK** | `agus.setiawan@politeknik.ac.id` | `password123` | — | Memeriksa jenis `scope=jurusan`: **`SK-AKTIF`**, **`REC-LOMBA`** |
| **Window C1** | **Dosen (Kaprodi TI)** | `verifikator@politeknik.ac.id` | `password123` | `123456` | Pejabat tahap 1 (`SP-MAGANG-TI` & `ACC-MBKM`) |
| **Window C2** | **Dosen (Kajur JTIK)** | `dosen@politeknik.ac.id` | `password123` | `123456` | Pejabat akhir JTIK (`SP-MAGANG-TI`, `SK-AKTIF`, dll.) |
| **Window C3** | **Dosen (Sekjur JTIK)** | `hendra.wijaya@politeknik.ac.id` | `password123` | `123456` | Opsional untuk **Case 3 (Ubah Alur)** |
| **Window D** | **Publik (Tanpa Login)** | *Incognito / Guest* | — | — | Akses `http://localhost:8000/verification` |

---

## 📊 Daftar 6 Case di Modul 2

| Case | Skenario | Jenis Dokumen | Status |
| :--- | :--- | :--- | :---: |
| **Case 1** | Jalur Lancar Jaya Multi-Tahap (tanpa revisi & tanpa ubah alur) | `SP-MAGANG-TI` | ✅ |
| **Case 2** | Siklus Revisi dari Staff TU → Unggah Ulang Mahasiswa (`v2`) → Sah | `SK-AKTIF` | ✅ |
| **Case 3** | Perubahan Alur (`Ubah Alur`) oleh Staff TU + Validasi Negatif & Log Alur | `SP-MAGANG-TI` | ✅ |
| **Case 4** | Uji PIN Salah & Penolakan Permanen oleh Dosen (`Tolak`) | `ACC-MBKM` | ⬜ |
| **Case 5** | Tanda Tangan Massal Dosen + Filter, Pencarian & Tab Staff TU | `ACC-MBKM` (x2) | ⬜ |
| **Case 6** | Uji Negatif Upload PDF (Tanpa Penanda `{{...}}` / Non-PDF) & **Setujui Massal (ACC)** Dosen | `SP-MAGANG-TI` (x2) | ⬜ |
| **Case 7** | **Minta Revisi** Pejabat Awal (`revision_from_approver`): Diperbaiki Staff TU (`v2`) & Eskalasi **Kembalikan ke Mahasiswa** (`revision_from_staff`) | `ACC-MBKM` | ⬜ |

---

## ✅ CASE 1: Alur Lancar Jaya Multi-Tahap (Tanpa Perubahan Alur)

> **Tujuan:** Menguji alur lengkap 3 tahap (`Staff TU Prodi` → `Kaprodi TI [Sign]` → `Kajur JTIK [Sign]`) sampai **Nomor Surat Resmi** terbit, muncul di arsip, dan lolos verifikasi publik.

- [x] **Langkah 1.1 — Katalog Template & Ajukan Dokumen Baru** *(Catatan: Anda sudah mencentang langkah awal ini sebelumnya; ulangi hanya jika ingin memakai dokumen baru berjudul khusus Case 1)*
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/templates` → lalu `http://localhost:8000/submissions/create`
  - **Aksi:**
    1. Di `/templates`, cari **Surat Pengantar Magang - D4 Teknik Informatika**, klik detail (`/templates/1`), cek pratinjau PDF, aturan pengeditan, & stepper alur (`Staff TU` → `Kaprodi` → `Kajur`), lalu klik **Unduh Template** (`template_pengantar_magang_prodi_TI.pdf`).
    2. Buka `/submissions/create`, pilih jenis dokumen **Surat Pengantar Magang — TI**, isi Judul `"Case 1 - Magang Lancar Jaya"`, unggah PDF template yang baru diunduh, pastikan muncul badge hijau penanda sistem lengkap, lalu klik **Ajukan Dokumen**.
  - **Ekspektasi:** Redirect ke `/my-documents/in-progress`, dokumen `PGJ-2026-xxxx` muncul di daftar dengan status menunggu pemeriksaan Staff TU. *(Catat Kode Pengajuan-nya: `________________`)*
  > **Catatan Langkah 1.1:**
    -  

- [x] **Langkah 1.2 — Pemeriksaan Awal Staff TU (Cek Validasi Checklist & Teruskan)**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/staff/dashboard` → `http://localhost:8000/staff/queue/needs-review`
  - **Aksi:**
    1. Cek angka *Perlu Diperiksa* di Beranda dan cari dokumen `"Case 1 - Magang Lancar Jaya"` di tab **Perlu Diperiksa**.
    2. Klik dokumen untuk membuka detail (`/staff/queue/detail/{id}`). Pastikan iframe preview PDF tampil dan panel kanan **Alur dokumen** menampilkan `Staff TU` → `Kaprodi` → `Kajur`.
    3. **Tes kunci checklist:** Klik **Teruskan** *sebelum* mencentang checklist → pastikan muncul peringatan harus **3/3 Terpenuhi**.
    4. Centang ketiga kotak **Checklist verifikasi (3/3)**, isi *Catatan pemeriksa (opsional)* mis. `"Berkas Case 1 lengkap"`, klik **Teruskan** → di modal *Teruskan dokumen*, langsung klik **Teruskan** (jangan klik *Ubah alur*).
  - **Ekspektasi:** Dokumen hilang dari tab **Perlu Diperiksa** dan berpindah ke tab **Sedang Berjalan** (`/staff/queue/in-progress`).
  > **Catatan Langkah 1.2:**
    - 

- [x] **Langkah 1.3 — Tanda Tangan Tahap 1 oleh Kaprodi TI**
  - **Window & Akun:** Window C1 — `verifikator@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/tanda-tangan`
  - **Aksi:**
    1. Buka detail dokumen `"Case 1 - Magang Lancar Jaya"`. Pastikan catatan pemeriksaan dari Staff TU tampil di kartu *Informasi pengajuan*.
    2. Klik **Tanda Tangani** → tunggu iframe di modal **Pratinjau Hasil Tanda Tangan** memuat preview dokumen dengan spesimen TTD → klik **Konfirmasi, lanjut ke PIN**.
    3. Masukkan PIN **`123456`** → klik **Tanda Tangani**.
  - **Ekspektasi:** Muncul modal sukses *Dokumen berhasil ditandatangani*. Jika dicek di Window A (`/my-documents/in-progress`), stepper dokumen bergerak ke langkah **Kajur**.
  > **Catatan Langkah 1.3:**
    - 

- [x] **Langkah 1.4 — Tanda Tangan Akhir oleh Kajur JTIK & Penerbitan Nomor Surat**
  - **Window & Akun:** Window C2 — `dosen@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/tanda-tangan`
  - **Aksi:**
    1. Buka detail dokumen `"Case 1 - Magang Lancar Jaya"`.
    2. Klik **Tanda Tangani** → konfirmasi modal **Pratinjau Hasil Tanda Tangan** → masukkan PIN **`123456`** → klik **Tanda Tangani**.
  - **Ekspektasi:** Muncul modal sukses disertai **Nomor Surat Resmi** yang terbit otomatis. *(Catat Nomor Suratnya: `________________`)*
  > **Catatan Langkah 1.4:**
    - 

- [x] **Langkah 1.5 — Verifikasi Hasil Akhir Lintas Role (Mahasiswa, Dosen, Staff TU, Publik)**
  - **Window & Akun:** Semua Window (`A`, `C1/C2`, `B1`, dan `D` tanpa login)
  - **URL & Aksi per Window:**
    1. **Window A (`mahasiswa@politeknik.ac.id`)** di `/my-documents/completed`: dokumen Case 1 tampil dengan Nomor Surat Resmi; klik **Unduh** dan cek PDF hasil unduhan sudah tertempel TTD & QR. Cek juga lonceng notifikasi di topbar.
    2. **Window C2 (`dosen@politeknik.ac.id`)** di `/dosen/riwayat`: dokumen muncul dengan tombol **Unduh** aktif & tombol **Cek Verifikasi**.
    3. **Window B1 (`stafftu@politeknik.ac.id`)** di `/staff/queue/completed` dan `/staff/archive` (tab `Selesai`): dokumen tampil beserta No. Dokumen Sah; klik di Arsip untuk membuka drawer detail kanan.
    4. **Window D (Tanpa login)** di `/verification`: uji cari dengan **Kode Pengajuan** (`PGJ-2026-xxxx`) **DAN** dengan **Nomor Surat Resmi** → harus tampil **Valid / Sah** beserta jejak pejabat; lalu uji kode palsu `DOC-PALSU-999` → harus **Tidak Ditemukan**.
  - **Ekspektasi:** Seluruh data konsisten antar 4 role dan layanan verifikasi publik.
  > **Catatan Langkah 1.5:**
    - 

### 📝 Scorecard Case 1
- **Status Case 1:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🔁 CASE 2: Siklus Revisi Staff TU → Unggah Ulang Mahasiswa (`v2`) → Sah

> **Tujuan:** Menguji alur pengembalian dokumen untuk revisi (`revision_needed`), notifikasi ke mahasiswa, unggah ulang versi baru (`v2`), dan penerusan ulang hingga sah — sekaligus menguji jalur `review_scope = jurusan` (`SK-AKTIF`) lewat **Admin Jurusan**.

- [x] **Langkah 2.1 — Mahasiswa Mengajukan `SK-AKTIF` Baru**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/templates` (untuk unduh template `Surat Keterangan Mahasiswa Aktif JTIK` jika belum punya) → `http://localhost:8000/submissions/create`
  - **Aksi:** Pilih jenis **Surat Keterangan Mahasiswa Aktif (`SK-AKTIF`)**, isi Judul `"Case 2 - Uji Revisi SK Aktif"`, unggah PDF `storage/templates/template_surat_aktif_jtik.pdf` (atau hasil unduhan dari `/templates/6`), lalu klik **Ajukan Dokumen**.
  - **Ekspektasi:** Dokumen masuk ke `/my-documents/in-progress` (`PGJ-2026-xxxx`). Karena `SK-AKTIF` bertipe `scope=jurusan`, antrean masuk ke **Admin Jurusan JTIK** (bukan `stafftu@`).
  > **Catatan Langkah 2.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 2.2 — Admin Jurusan Mengembalikan Dokumen untuk Revisi**
  - **Window & Akun:** Window B2 — `agus.setiawan@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/staff/queue/needs-review`
  - **Aksi:**
    1. Buka detail `"Case 2 - Uji Revisi SK Aktif"` (`/staff/queue/detail/{id}`).
    2. Klik tombol merah **Tolak** pada sticky bottom bar.
    3. Coba klik **Tolak Dokumen** dalam keadaan textarea kosong → pastikan browser menahan submit.
    4. Isi alasan revisi: `"Semester dan keterangan keperluan pada isi surat belum lengkap, mohon unggah ulang."` → klik **Tolak Dokumen**.
  - **Ekspektasi:** Dokumen pindah ke tab **Ditolak** (`/staff/queue/rejected`) dengan alasan tampil di kolom tabel.
  > **Catatan Langkah 2.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 2.3 — Mahasiswa Melihat Alasan & Mengunggah Ulang Versi 2 (`v2`)**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/my-documents/revision`
  - **Aksi:**
    1. Cek lonceng notifikasi di topbar (ada notif *Permintaan Revisi Dokumen*).
    2. Di `/my-documents/revision`, temukan `"Case 2 - Uji Revisi SK Aktif"`, pastikan alasan revisi dari Staff TU tampil.
    3. Klik **Unggah Ulang** (membuka modal *Unggah ulang dokumen*), pilih file PDF `template_surat_aktif_jtik.pdf`, isi catatan `"Sudah diperbaiki sesuai catatan TU"`, lalu klik **Kirim Perbaikan**.
  - **Ekspektasi:** Redirect ke `/my-documents/in-progress`, status kembali menunggu pemeriksaan Staff TU. Jika buka detailnya (`/my-documents/{id}`), tercatat versi berkas **v2**.
  > **Catatan Langkah 2.3:**
    - 

- [x] **Langkah 2.4 — Admin Jurusan Memeriksa Ulang & Meneruskan ke Kajur**
  - **Window & Akun:** Window B2 — `agus.setiawan@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/staff/queue/needs-review`
  - **Aksi:**
    1. Buka kembali detail `"Case 2 - Uji Revisi SK Aktif"`.
    2. Cek di bagian atas *Pratinjau Dokumen*: apakah pil versi `v1` dan `v2` dapat dicek, dan banner alasan revisi sebelumnya sudah hilang. *(Catatan: tombol "Unggah Perbaikan" milik Staff TU di sebelah "Unduh Dokumen" adalah simulasi UI; yang dipakai di alur ini adalah unggah ulang dari Mahasiswa).*
    3. Centang **3/3 Checklist verifikasi**, klik **Teruskan** → **Teruskan**.
  - **Ekspektasi:** Dokumen berpindah ke tab **Sedang Berjalan** (`/staff/queue/in-progress`) menuju **Kajur JTIK** (`dosen@politeknik.ac.id`).
  > **Catatan Langkah 2.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 2.5 — Kajur JTIK Mengesahkan Dokumen Revisi**
  - **Window & Akun:** Window C2 — `dosen@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/tanda-tangan`
  - **Aksi:** Buka detail `"Case 2 - Uji Revisi SK Aktif"`, klik **Tanda Tangani**, konfirmasi pratinjau, masukkan PIN **`123456`**.
  - **Ekspektasi:** Nomor surat resmi terbit, dan di Window A (`/my-documents/completed`) dokumen tampil berstatus Selesai dan dapat diunduh.
  > **Catatan Langkah 2.5:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 2
- **Status Case 2:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🔀 CASE 3: Perubahan Alur (`Ubah Alur`) oleh Staff TU + Dampak Antrean & Log Alur

> **Tujuan:** Menguji kustomisasi alur persetujuan per dokumen (mengubah `Kaprodi [Sign]` → `Kaprodi [ACC]`, menambah `Sekjur [ACC]`, mempertahankan `Kajur [Sign]`), menguji validasi wajib ada minimal 1 penandatangan, serta memastikan tercatat di **Log Alur**.

- [x] **Langkah 3.1 — Mahasiswa Mengajukan `SP-MAGANG-TI` Baru**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/submissions/create`
  - **Aksi:** Pilih **Surat Pengantar Magang — TI**, isi Judul `"Case 3 - Uji Ubah Alur"`, unggah `template_pengantar_magang_prodi_TI.pdf`, klik **Ajukan Dokumen**.
  - **Ekspektasi:** Dokumen masuk ke `/my-documents/in-progress` (alur awal default: `Staff TU` → `Kaprodi [Sign]` → `Kajur [Sign]`).
  > **Catatan Langkah 3.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 3.2 — Staff TU Prodi Menguji Validasi Negatif & Menyimpan Alur Baru**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/staff/queue/needs-review`
  - **Aksi:**
    1. Buka detail `"Case 3 - Uji Ubah Alur"` → centang **3/3 Checklist verifikasi**.
    2. Klik tombol **Ubah Alur** (di kartu *Alur dokumen* kanan).
    3. **Uji validasi negatif:** Ubah semua langkah menjadi aksi **`ACC`** (sehingga 0 penandatangan) → cek apakah banner validasi berubah menjadi error dan tidak mengizinkan alur tanpa penandatangan.
    4. **Atur alur valid baru:**
       - Langkah 2: **Kaprodi** (`Bambang Warsuta`) → ubah aksinya ke **`ACC`** (`verify`).
       - Klik **+ Tambah Langkah** → pilih posisi **Sekretaris Jurusan** (`Ir. Hendra Wijaya, M.T.`) dengan aksi **`ACC`** (`verify`).
       - Langkah terakhir: **Kajur** (`Dr. Hata Maulana`) → pastikan aksinya **`Tanda Tangan`** (`sign`).
    5. Isi *Alasan perubahan alur*: `"Kaprodi dan Sekjur melakukan ACC draf sebelum ditandatangani Kajur"`, klik **Simpan Alur** → di modal *Teruskan dokumen*, pastikan tampil pill **`Alur disesuaikan`**, lalu klik **Teruskan**.
  - **Ekspektasi:** Dokumen masuk ke **Sedang Berjalan** (`/staff/queue/in-progress`) dengan alur baru (`Kaprodi` → `Sekjur` → `Kajur`).
  > **Catatan Langkah 3.2:**
    -   disable button simpan alur, jika tidak memenuhi kriteria ![alt text](image.png)

- [x] **Langkah 3.3 — Kaprodi TI Melihat Dokumen Masuk di Tab `ACC` (Bukan Tanda Tangan)**
  - **Window & Akun:** Window C1 — `verifikator@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/tanda-tangan` → lalu `http://localhost:8000/dosen/perlu-tindakan/acc`
  - **Aksi:**
    1. Cek dulu `/dosen/perlu-tindakan/tanda-tangan` — pastikan `"Case 3 - Uji Ubah Alur"` **TIDAK** muncul di sini.
    2. Buka `/dosen/perlu-tindakan/acc` — pastikan dokumen Case 3 muncul di sini!
    3. Buka detailnya, klik **Setujui (ACC)** → konfirmasi → masukkan PIN **`123456`**.
  - **Ekspektasi:** Dokumen berpindah dari Kaprodi ke antrean **ACC** milik **Sekjur JTIK**.
  > **Catatan Langkah 3.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 3.4 — Sekjur JTIK Memberi `ACC` → Kajur JTIK Menandatangani**
  - **Window & Akun:**
    - Pertama: Window C3 — `hendra.wijaya@politeknik.ac.id` / `password123` (PIN: `123456`)
    - Kedua: Window C2 — `dosen@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `/dosen/perlu-tindakan/acc` (Sekjur) → lalu `/dosen/perlu-tindakan/tanda-tangan` (Kajur)
  - **Aksi:**
    1. Di **Window C3 (`hendra.wijaya@`)**, buka `/dosen/perlu-tindakan/acc`, buka detail `"Case 3 - Uji Ubah Alur"`, klik **Setujui (ACC)** dengan PIN **`123456`**.
    2. Di **Window C2 (`dosen@`)**, buka `/dosen/perlu-tindakan/tanda-tangan`, cek timeline di detail menampilkan urutan yang sudah disesuaikan (`Staff TU` → `Kaprodi` → `Sekjur` → `Kajur`), lalu **Tanda Tangani** dengan PIN **`123456`**.
  - **Ekspektasi:** Dokumen sah terbit nomor surat resmi.
  > **Catatan Langkah 3.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 3.5 — Cek Rekaman Perubahan di Log Alur Staff TU**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/staff/logs?tab=alur`
  - **Aksi:** Buka halaman **Riwayat & Log** tab **Log Alur**, cari entri untuk `"Case 3 - Uji Ubah Alur"`.
  - **Ekspektasi:** Tercatat aktor (`Admin Prodi TI`), waktu, perbandingan alur sebelum vs sesudah, dan alasan perubahan alur.
  > **Catatan Langkah 3.5:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 3
- **Status Case 3:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🚫 CASE 4: Uji PIN Salah & Penolakan Permanen oleh Dosen (`Tolak`)

> **Tujuan:** Memastikan input PIN salah tidak menandatangani/meloloskan dokumen, dan penolakan oleh Dosen menghentikan siklus dokumen secara permanen (`rejected`) di sisi Mahasiswa maupun Staff TU.

- [x] **Langkah 4.1 — Mahasiswa Mengajukan `ACC-MBKM` Baru & Staff TU Meneruskan**
  - **Window & Akun:** Window A (`mahasiswa@politeknik.ac.id`) → Window B1 (`stafftu@politeknik.ac.id`)
  - **URL:** `/submissions/create` (Mahasiswa) → `/staff/queue/needs-review` (Staff TU)
  - **Aksi:**
    1. Di Window A (`mahasiswa@`), pilih jenis **Surat Persetujuan MBKM (`ACC-MBKM`)**, isi Judul `"Case 4 - Uji PIN Salah & Tolak Dosen"`, unggah `storage/templates/template_persetujuan_mbkm_jtik.pdf` (atau unduh dari `/templates/8`), lalu **Ajukan Dokumen**.
    2. Di Window B1 (`stafftu@`), buka detail dokumen tersebut, centang **3/3 Checklist**, klik **Teruskan** → **Teruskan**.
  - **Ekspektasi:** Dokumen berpindah ke antrean **Tanda Tangan** milik Kaprodi TI (`verifikator@politeknik.ac.id`).
  > **Catatan Langkah 4.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 4.2 — Kaprodi TI Menguji PIN Salah (`000000`)**
  - **Window & Akun:** Window C1 — `verifikator@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/tanda-tangan`
  - **Aksi:**
    1. Buka detail `"Case 4 - Uji PIN Salah & Tolak Dosen"`.
    2. Klik **Tanda Tangani** → konfirmasi pratinjau → masukkan PIN salah **`000000`** → klik **Tanda Tangani**.
  - **Ekspektasi:** Muncul pesan error PIN tidak valid, tidak masuk ke modal sukses, dan saat halaman di-refresh dokumen tetap berstatus menunggu tanda tangan di antrean Kaprodi.
  > **Catatan Langkah 4.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 4.3 — Kaprodi TI Melakukan Penolakan Permanen (`Tolak`)**
  - **Window & Akun:** Window C1 — `verifikator@politeknik.ac.id` / `password123`
  - **URL:** Masih di halaman detail `"Case 4 - Uji PIN Salah & Tolak Dosen"`
  - **Aksi:**
    1. Tutup modal PIN jika masih terbuka, lalu klik tombol merah **Tolak** di action bar bawah.
    2. Coba klik **Tolak Dokumen** dalam keadaan kosong (pastikan tertahan validasi wajib).
    3. Klik salah satu chip **PILIH CEPAT** (mis. *"Data tidak sesuai"*) atau tulis alasan tambahan → klik **Tolak Dokumen**.
  - **Ekspektasi:** Redirect ke daftar antrean; dokumen `"Case 4 - Uji PIN Salah & Tolak Dosen"` hilang dari antrean *Perlu Tindakan* dan tercatat di `/dosen/riwayat`.
  > **Catatan Langkah 4.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 4.4 — Verifikasi Status Ditolak Permanen di Mahasiswa & Staff TU**
  - **Window & Akun:** Window A (`mahasiswa@politeknik.ac.id`) & Window B1 (`stafftu@politeknik.ac.id`)
  - **URL:** `/my-documents/revision` & `/my-documents/in-progress` (Mahasiswa) · `/staff/queue/rejected` & `/staff/archive?tab=dibatalkan` (Staff TU)
  - **Aksi & Ekspektasi:**
    1. Di **Window A (`mahasiswa@`)**: cek notifikasi *Pengajuan Dokumen Ditolak*, buka detail dokumen Case 4 — pastikan statusnya **Ditolak** secara permanen beserta alasan penolakan (dan **tidak** memunculkan tombol unggah ulang revisi).
    2. Di **Window B1 (`stafftu@`)**: cek tab **Ditolak** (`/staff/queue/rejected`) dan **Arsip Surat > Dibatalkan** (`/staff/archive?tab=dibatalkan`) menampilkan dokumen Case 4 beserta alasan penolakannya.
  > **Catatan Langkah 4.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 4
- **Status Case 4:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## ⚡ CASE 5: Tanda Tangan Massal Dosen + Filter, Pencarian & Tab Staff TU

> **Tujuan:** Menguji fitur pemrosesan banyak dokumen sekaligus (**Tanda Tangan Massal**) dengan 1x input PIN, memastikan nomor surat terbit unik berurutan (tidak bentrok), serta menguji filter/pencarian di antrean Staff TU.

- [x] **Langkah 5.1 — Mahasiswa Mengajukan 2 Dokumen `ACC-MBKM` Baru**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/submissions/create`
  - **Aksi:** Buat 2 pengajuan berturut-turut menggunakan `ACC-MBKM` (`template_persetujuan_mbkm_jtik.pdf`):
    1. Judul `"Case 5 - Batch A"`
    2. Judul `"Case 5 - Batch B"`
  - **Ekspektasi:** Keduanya masuk ke `/my-documents/in-progress`.
  > **Catatan Langkah 5.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [x] **Langkah 5.2 — Staff TU Menguji Pencarian, Filter Jenis & Meneruskan Keduanya**
  - **Window & Akun:** Window B1 — `stafftu@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/staff/queue/needs-review`
  - **Aksi:**
    1. Uji ketik `"Case 5"` di kotak pencarian → pastikan hanya 2 dokumen Batch tampil; uji bersihkan (`×`).
    2. Uji ubah dropdown *Jenis Dokumen* ke `Surat Persetujuan MBKM` → lalu kembalikan ke `Semua Jenis`.
    3. Uji klik tab **Sedang Berjalan**, **Selesai**, **Ditolak**, lalu kembali ke **Perlu Diperiksa**.
    4. Buka masing-masing `"Case 5 - Batch A"` dan `"Case 5 - Batch B"`, centang 3/3 checklist, dan klik **Teruskan**.
  - **Ekspektasi:** Live search/filter & perpindahan tab berjalan mulus tanpa error; kedua dokumen berpindah ke antrean Kaprodi TI.
  > **Catatan Langkah 5.2:**


- [ ] **Langkah 5.3 — Kaprodi TI Melakukan `Tanda Tangan Massal`**
  - **Window & Akun:** Window C1 — `verifikator@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/tanda-tangan`
  - **Aksi:**
    1. Centang checkbox pada baris `"Case 5 - Batch A"` dan `"Case 5 - Batch B"` → pastikan bar aksi massal di bawah tampil bertuliskan **`Tanda Tangani 2 Dokumen`**.
    2. Klik **`Tanda Tangani 2 Dokumen`** → cek ringkasan 2 dokumen di modal *Tanda tangan massal* → uji masukkan PIN salah **`000000`** dulu (pastikan muncul error PIN salah).
    3. Masukkan PIN benar **`123456`** → klik tombol submit di modal.
  - **Ekspektasi:** Modal menampilkan status sukses untuk ke-2 dokumen; cek di `/dosen/riwayat` dan `/staff/archive` bahwa `"Case 5 - Batch A"` dan `"Case 5 - Batch B"` masing-masing mendapat **Nomor Surat Resmi yang berbeda dan berurutan**.
  > **Catatan Langkah 5.3:**
    - hapus checkbox di samping kiri Surat Persetujuan MBKM karena checkbox di bawahnya sudah dapat mengseelect semua ![alt text](image-1.png)
    - saat submit tanda tangan massal, ada error di UI "Server mengembalikan respons tidak valid (HTTP 200). Muat ulang halaman atau cek log server."

    ini log jalan server php
[Tue Dec  1 21:23:44 2026] [::1]:56454 Accepted
[Tue Dec  1 21:24:11 2026] [::1]:56454 [422]: POST /dosen/perlu-tindakan/massal
[Tue Dec  1 21:24:11 2026] [::1]:56454 Closing
[Tue Dec  1 21:24:15 2026] [::1]:64864 Accepted
[Tue Dec  1 21:24:16 2026] PHP Warning:  Undefined variable $isRevisionFromApprover in D:\kuliah\semester 3\PBL ETTD\codes\signet\app
\Services\DocumentWorkflow.php on line 1576
[Tue Dec  1 21:24:17 2026] PHP Warning:  Undefined variable $isRevisionFromApprover in D:\kuliah\semester 3\PBL ETTD\codes\signet\app
\Services\DocumentWorkflow.php on line 1576
[Tue Dec  1 21:24:18 2026] PHP Warning:  Undefined variable $isRevisionFromApprover in D:\kuliah\semester 3\PBL ETTD\codes\signet\app
\Services\DocumentWorkflow.php on line 1576
[Tue Dec  1 21:24:20 2026] PHP Warning:  Undefined variable $isRevisionFromApprover in D:\kuliah\semester 3\PBL ETTD\codes\signet\app
\Services\DocumentWorkflow.php on line 1576
[Tue Dec  1 21:24:21 2026] PHP Warning:  Undefined variable $isRevisionFromApprover in D:\kuliah\semester 3\PBL ETTD\codes\signet\app
\Services\DocumentWorkflow.php on line 1576
[Tue Dec  1 21:24:22 2026] PHP Warning:  Undefined variable $isRevisionFromApprover in D:\kuliah\semester 3\PBL ETTD\codes\signet\app
\Services\DocumentWorkflow.php on line 1576

### 📝 Scorecard Case 5
- **Status Case 5:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🧪 CASE 6: Uji Negatif Upload PDF (Tanpa Penanda) & `Setujui Massal (ACC)` Dosen

> **Tujuan:** Memastikan sistem menolak berkas non-PDF atau PDF yang tidak memiliki penanda wajib `{{...}}`, serta menguji fitur **Setujui Massal (`ACC Massal`)** di `/dosen/perlu-tindakan/acc`.

- [ ] **Langkah 6.1 — Uji Negatif Upload PDF di Form Mahasiswa**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/submissions/create`
  - **Aksi:**
    1. Pilih jenis **Surat Pengantar Magang — TI (`SP-MAGANG-TI`)** (perhatikan daftar penanda wajib `{{...}}` yang muncul di form).
    2. **Uji file bukan PDF:** Coba unggah file `.png`/`.jpg`/`.docx` (mis. `public/assets/images/contoh-tanda-tangan-resmi.png`) → cek pesan error format berkas.
    3. **Uji PDF tanpa penanda wajib:** Coba unggah PDF yang tidak punya penanda `SP-MAGANG-TI` (mis. `storage/templates/template_bebas_pustaka_mandiri.pdf` atau file PDF buatan sendiri dari Word kosong/Print-to-PDF) → tunggu respons validasi `/submissions/validate-upload`.
  - **Ekspektasi:** Muncul status peringatan/error bahwa penanda sistem wajib tidak ditemukan pada PDF, dan pengajuan tidak lolos dengan berkas tidak valid.
  > **Catatan Langkah 6.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 6.2 — Siapkan 2 Dokumen untuk Uji `Setujui Massal (ACC)`**
  - **Window & Akun:** Window A (`mahasiswa@politeknik.ac.id`) → Window B1 (`stafftu@politeknik.ac.id`)
  - **URL:** `/submissions/create` (Mahasiswa) → `/staff/queue/needs-review` (Staff TU)
  - **Aksi:**
    1. Di Window A (`mahasiswa@`), ajukan 2 dokumen **`SP-MAGANG-TI`** baru dengan file valid (`template_pengantar_magang_prodi_TI.pdf`): `"Case 6 - ACC Massal 1"` dan `"Case 6 - ACC Massal 2"`.
    2. Di Window B1 (`stafftu@`), buka detail masing-masing dokumen → centang **3/3 Checklist** → klik **Ubah Alur** → ubah langkah **Kaprodi** (`Bambang Warsuta`) menjadi aksi **`ACC`** (`verify`), biarkan **Kajur** (`Dr. Hata Maulana`) tetap **`Tanda Tangan`** (`sign`), klik **Simpan Alur** → klik **Teruskan**.
  - **Ekspektasi:** Kedua dokumen berpindah ke tab **ACC** milik Kaprodi TI (`verifikator@politeknik.ac.id`).
  > **Catatan Langkah 6.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 6.3 — Kaprodi TI Melakukan `Setujui Massal (ACC)`**
  - **Window & Akun:** Window C1 — `verifikator@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/acc`
  - **Aksi:**
    1. Centang checkbox pada `"Case 6 - ACC Massal 1"` dan `"Case 6 - ACC Massal 2"`.
    2. Pastikan bar bawah muncul bertuliskan **`Setujui 2 Dokumen`**, klik tombol tersebut.
    3. Pada modal *Setujui Massal*, masukkan PIN **`123456`** → klik submit.
  - **Ekspektasi:** Keduanya hilang dari `/dosen/perlu-tindakan/acc` dan langsung muncul di antrean **Tanda Tangan** milik Kajur JTIK!
  > **Catatan Langkah 6.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 6.4 — Kajur JTIK Menyelesaikan 2 Dokumen Hasil `ACC Massal`**
  - **Window & Akun:** Window C2 — `dosen@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/tanda-tangan`
  - **Aksi:** Centang `"Case 6 - ACC Massal 1"` dan `"Case 6 - ACC Massal 2"`, klik **`Tanda Tangani 2 Dokumen`**, masukkan PIN **`123456`**.
  - **Ekspektasi:** Keduanya sah berstatus `signed` dengan nomor surat resmi masing-masing.
  > **Catatan Langkah 6.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 6
- **Status Case 6:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🏁 Rekap Akhir Modul 2

- **Status Keseluruhan Modul 2:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Ringkasan yang Sesuai:**
  - ...
- **Daftar Temuan / Bug untuk Diperbaiki (copy dari catatan langkah di atas):**
  1. `[Langkah X.Y - URL]` ...
  2. `[Langkah X.Y - URL]` ...


---

## 🔄 CASE 7: Minta Revisi Pejabat Awal (`revision_from_approver`) — Diperbaiki Staff TU & Eskalasi Kembalikan ke Mahasiswa

> **Tujuan:** Memverifikasi alur **Minta Revisi** oleh pejabat awal (sebelum ada persetujuan Dosen lain), penanganan di tab **Ditolak** Staff TU (baik perbaikan langsung oleh Staff TU maupun eskalasi **Kembalikan ke Mahasiswa**), serta memastikan **Tolak Permanen** (Case 4) pada pejabat berikutnya tetap berjalan terpisah.

- [ ] **Langkah 7.1 — Pejabat Awal Mengajukan `Minta Revisi`**
  - **Prasyarat:** Dokumen `ACC-MBKM` telah diteruskan oleh Staff TU ke Kaprodi TI (belum ada persetujuan Dosen pada alur).
  - **Aksi (Window C — `kaprodi.ti@`):**
    1. Buka detail dokumen pada `/dosen/perlu-tindakan`.
    2. Pastikan tombol **Minta Revisi** tersedia (karena belum ada pejabat yang menyetujui).
    3. Klik **Minta Revisi**, isi catatan revisi (misal: `"Lampiran perlu disesuaikan format prodi."`), lalu kirim.
  - **Ekspektasi:** Status dokumen menjadi `revision_needed` (`revision_from_approver`); Staff TU menerima notifikasi; pada sisi Mahasiswa (`Window A`), tombol **Unggah Ulang** terkunci dengan pesan bahwa revisi sedang ditangani Staff TU.

- [ ] **Langkah 7.2A — Jalur Perbaikan Langsung oleh Staff TU (`Unggah Revisi`)**
  - **Aksi (Window B — `staff.tu@`):**
    1. Buka tab **Ditolak** pada `/staff/document-queue`, buka detail dokumen `revision_from_approver`.
    2. Unggah berkas perbaikan `v2` melalui tombol **Unggah Revisi** (atau ubah alur jika diperlukan), lalu klik **Teruskan ke Kaprodi TI**.
  - **Ekspektasi:** Dokumen kembali ke antrean Kaprodi TI dengan versi `v2` dan dapat disahkan (`signed`).

- [ ] **Langkah 7.2B — Jalur Eskalasi `Kembalikan ke Mahasiswa`**
  - **Aksi (Window B — `staff.tu@`):**
    1. Pada dokumen `revision_from_approver` lain, klik tombol **Kembalikan ke Mahasiswa** pada sticky bottom bar.
    2. Isi alasan perbaikan wajib untuk pemohon pada modal, lalu klik **Kembalikan ke Mahasiswa**.
  - **Ekspektasi:** Halaman detail Staff TU menjadi *read-only* (kontrol perbaikan/penerusan disembunyikan); status asal revisi berubah menjadi `revision_from_staff`; Mahasiswa menerima notifikasi *Permintaan Revisi Dokumen*; tombol **Unggah Ulang** di sisi Mahasiswa (`Window A`) otomatis aktif kembali.

- [ ] **Langkah 7.3 — Mahasiswa Unggah Ulang `v2` → Staff TU Teruskan → Dosen Sahkan**
  - **Aksi (Window A → Window B → Window C):**
    1. Di Window A (`mahasiswa@`), klik **Unggah Ulang** dan kirim berkas perbaikan `v2`.
    2. Di Window B (`staff.tu@`), verifikasi dokumen kembali ke tab **Perlu Diperiksa** (`checking_staff`), lalu teruskan kembali ke Kaprodi TI.
    3. Di Window C (`kaprodi.ti@`), sahkan dokumen hingga berstatus `signed`.
  - **Ekspektasi:** Seluruh siklus eskalasi selesai hingga dokumen berstatus `signed` dan tercatat di riwayat/arsip.
