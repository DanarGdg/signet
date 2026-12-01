# 🎓 MODUL 3: Runbook E2E Testing — Alur Pengajuan Langsung ke Dosen (`langsung_dosen`)

Dokumen ini adalah panduan **klik-per-klik berurutan** khusus untuk menguji **Modul 3** (pengajuan surat/lembar bimbingan/persetujuan yang dikirim mahasiswa **langsung ke dosen**, tanpa melalui antrean awal Staff TU).
- **Semua Case menggunakan pengajuan dokumen baru via UI** (data bawaan database tidak disentuh).
- **Setiap langkah berdiri sendiri (self-contained):** selalu mencantumkan **Window & Akun Login**, **URL**, **Aksi Detail**, **Ekspektasi**, dan **kolom Catatan** langsung di bawah langkahnya.

---

## ⚙️ Persiapan 1 Menit Sebelum Mulai

1. Pastikan server berjalan:
   ```bash
   php -S localhost:8000 -t public
   ```
2. Siapkan **Window/Profil Browser terpisah** (Normal, Incognito, Profil ke-2, Edge) agar tidak bolak-balik login/logout:

| Window | Peran | Email Login | Password | PIN | Kegunaan di Modul 3 |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Window A** | **Mahasiswa (TI)** | `mahasiswa@politeknik.ac.id` *(atau NIM `4332301001`)* | `password123` | `123456` | Pengaju dokumen `ACC-TA` & `Lainnya` |
| **Window C1** | **Dosen Biasa (JTIK)** | `budi.santoso@politeknik.ac.id` | `password123` | `123456` | Dosen tujuan utama tanpa jabatan Kaprodi/Kajur |
| **Window C2** | **Dosen (Kaprodi TI)** | `verifikator@politeknik.ac.id` | `password123` | `123456` | Pejabat struktural tujuan jalur `Lainnya` (Case 2) |
| **Window C3** | **Dosen Lain (JTIK)** | `ratna.wulandari@politeknik.ac.id` | `password123` | `123456` | Uji isolasi & blokir akses URL langsung antar-dosen (Case 5) |
| **Window B** | **Staff TU (Prodi/Jurusan)** | `stafftu@politeknik.ac.id` / `agus.setiawan@politeknik.ac.id` | `password123` | — | Cek isolasi sebelum pengalihan & tindak lanjut setelah **Alihkan ke TU** (Case 3) |
| **Window D** | **Publik (Tanpa Login)** | *Incognito / Guest* | — | — | Verifikasi publik di `http://localhost:8000/verification` |

---

## 📊 Daftar 5 Case di Modul 3

| Case | Skenario | Jenis Dokumen | Status |
| :--- | :--- | :--- | :---: |
| **Case 1** | Alur Lancar Jaya `ACC-TA` ke Dosen Biasa + Verifikasi Publik (Kode & Upload PDF) | `ACC-TA` | ⬜ |
| **Case 2** | Jalur Bebas Template (`Lainnya`) ke Pejabat Struktural + Tombol Cepat Kartu | `Lainnya` (`SYS-LAINNYA-DOSEN`) | ⬜ |
| **Case 3** | Pengalihan ke Staff TU (`Alihkan ke TU`) dari Dosen + Cek Antrean Staff TU | `ACC-TA` | ⬜ |
| **Case 4** | Uji PIN Salah (`000000`) & Penolakan Permanen oleh Dosen (`Tolak`) + Validasi Modal | `ACC-TA` | ⬜ |
| **Case 5** | Uji Negatif Lengkap (Form Mahasiswa, Isolasi Lintas-Dosen, Filter/Search, Route Guard) | `ACC-TA` | ⬜ |

---

## ✅ CASE 1: Alur Lancar Jaya `ACC-TA` ke Dosen Biasa (`Dr. Budi Santoso`)

> **Tujuan:** Menguji jalur lengkap `ACC-TA` dari pemilihan dosen tujuan (terisolasi per jurusan/prodi mahasiswa), masuk eksklusif ke **Dari Mahasiswa**, penandatanganan oleh Dosen Biasa, hingga verifikasi publik.

- [ ] **Langkah 1.1 — Mahasiswa Unduh Template `ACC-TA` & Mengajukan ke Dosen Biasa**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/templates` → lalu `http://localhost:8000/submissions/create`
  - **Aksi:**
    1. Buka `/templates`, cari **Persetujuan Pembimbing Tugas Akhir JTIK** (`/templates/9`), cek pratinjau PDF & stepper alurnya (`Dosen Tujuan`), lalu klik **Unduh Template** (`template_persetujuan_ta_jtik.pdf`).
    2. Buka `/submissions/create`, pilih jenis **Persetujuan Pembimbing Tugas Akhir (`ACC-TA`)**.
    3. Buka dropdown **DOSEN TUJUAN**: periksa bahwa daftar dosen hanya menampilkan dosen di lingkungan JTIK/TI (tidak ada dosen Teknik Mesin/Elektro/Akuntansi), lalu pilih **`Dr. Budi Santoso, M.T.`**.
    4. Unggah `template_persetujuan_ta_jtik.pdf` (pastikan badge penanda hijau lolos), isi Perihal `"Case 1 - ACC TA Lancar Jaya"`, pastikan checkbox disclaimer *"Dokumen ini tidak memerlukan tanda tangan pejabat atau cap institusi."* & deklarasi kebenaran tercentang, lalu klik **Ajukan Dokumen**.
  - **Ekspektasi:** Redirect ke `/my-documents/in-progress`; muncul `PGJ-2026-xxxx` dengan alur mengarah langsung ke `Dr. Budi Santoso, M.T.` tanpa langkah Staff TU. *(Catat Kode Pengajuannya: `________________`)*
  > **Catatan Langkah 1.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.2 — Cek Isolasi Antrean (Tidak Masuk Staff TU & Tidak Masuk Tab TTD/ACC Dosen)**
  - **Window & Akun:** Window B (`stafftu@politeknik.ac.id`) & Window C1 (`budi.santoso@politeknik.ac.id`)
  - **URL:** `/staff/queue/needs-review` (Staff TU) · `/dosen/beranda`, `/dosen/perlu-tindakan/tanda-tangan`, `/dosen/perlu-tindakan/acc`, `/dosen/perlu-tindakan/dari-mahasiswa` (Dosen)
  - **Aksi & Ekspektasi:**
    1. Di **Window B (`stafftu@`)**: pastikan `"Case 1 - ACC TA Lancar Jaya"` **TIDAK** muncul di antrean Staff TU.
    2. Di **Window C1 (`budi.santoso@`)**:
       - Di `/dosen/beranda`: kartu metrik **Dari Mahasiswa** bertambah, sedangkan *Tanda Tangan* & *ACC* tidak ikut bertambah.
       - Di `/dosen/perlu-tindakan/tanda-tangan` dan `/dosen/perlu-tindakan/acc`: dokumen Case 1 **TIDAK** boleh muncul di kedua tab ini.
       - Di `/dosen/perlu-tindakan/dari-mahasiswa`: kartu `"Case 1 - ACC TA Lancar Jaya"` tampil dengan label `Langsung ke dosen` dan identitas mahasiswa `Danar Mahasiswa · 4332301001 · 5C`.
  > **Catatan Langkah 1.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.3 — Dosen Biasa Meninjau Detail, Zoom PDF, & Menandatangani**
  - **Window & Akun:** Window C1 — `budi.santoso@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa`
  - **Aksi:**
    1. Pada kartu `"Case 1 - ACC TA Lancar Jaya"`, klik tombol **Tinjau** (`/dosen/perlu-tindakan/dari-mahasiswa/{id}`).
    2. Cek metadata *Informasi pengajuan* (Pemohon, NIM, Prodi, Kelas, Perihal), alur timeline di kanan, dan uji tombol zoom PDF (`−` / `+`, mis. `75%`–`150%`).
    3. Klik **Tanda Tangani** → di modal **Pratinjau Hasil Tanda Tangan**, pastikan iframe preview PDF tertempel spesimen TTD Dr. Budi Santoso → klik **Konfirmasi, lanjut ke PIN**.
    4. Masukkan PIN **`123456`** → klik **Tanda Tangani**.
  - **Ekspektasi:** Muncul modal sukses *Dokumen berhasil ditandatangani*; setelah klik *Kembali ke Daftar*, dokumen hilang dari daftar `Dari Mahasiswa`.
  > **Catatan Langkah 1.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.4 — Verifikasi Hasil Akhir (`Mahasiswa`, `Dosen Riwayat`, `Publik Kode & Upload PDF`)**
  - **Window & Akun:** Window A (`mahasiswa@politeknik.ac.id`), Window C1 (`budi.santoso@politeknik.ac.id`), Window D (Publik tanpa login)
  - **URL & Aksi:**
    1. **Window A (`mahasiswa@`)** di `/my-documents/completed`: dokumen `"Case 1 - ACC TA Lancar Jaya"` tampil berstatus Selesai; klik **Unduh** dan buka PDF-nya untuk memastikan tanda tangan Dr. Budi Santoso & QR tertempel di berkas.
    2. **Window C1 (`budi.santoso@`)** di `/dosen/riwayat`: dokumen Case 1 tampil di riwayat; cek tombol **Unduh** aktif & link **Cek Verifikasi** berfungsi.
    3. **Window D (Publik `/verification`):**
       - Tab **Cek dengan Kode**: masukkan **Kode Pengajuan** (`PGJ-2026-xxxx`) → harus tampil **Valid / Sah** (penandatangan `Dr. Budi Santoso, M.T.`).
       - Tab **Unggah PDF**: unggah file PDF hasil unduhan dari langkah 1 di atas → hash file harus terverifikasi cocok/sah!
  - **Ekspektasi:** Seluruh jejak pengesahan dosen biasa valid dari hulu ke hilir.
  > **Catatan Langkah 1.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 1
- **Status Case 1:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 📎 CASE 2: Jalur Bebas Template (`Lainnya`) ke Pejabat Struktural + Tombol Cepat Kartu

> **Tujuan:** Menguji opsi **"Pilih Lainnya"** (`/submissions/create?type=lainnya`) yang tidak mewajibkan penanda `{{...}}`, mengarahkannya ke pejabat struktural (**Kaprodi TI**), memastikan tidak tercampur ke antrean TTD pejabat, dan mengetes tombol cepat **Tanda Tangani** langsung dari kartu.

- [ ] **Langkah 2.1 — Mahasiswa Mengajukan Dokumen via `Lainnya` (`PDF Bebas`)**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/submissions/create`
  - **Aksi:**
    1. Di bagian *Jenis Dokumen*, klik tautan **"Pilih Lainnya."** (sehingga URL menjadi `/submissions/create?type=lainnya` atau pilih `Lainnya` di dropdown).
    2. Di dropdown **DOSEN TUJUAN**, pilih **`Bambang Warsuta, S.Kom., M.T.I.`** (Kaprodi TI).
    3. Unggah PDF bebas tanpa penanda `{{...}}` (mis. `public/assets/docs/sample_template.pdf`) — perhatikan badge info menyatakan penanda template tidak diperiksa untuk jenis `Lainnya`.
    4. Isi Perihal `"Case 2 - Logbook Bimbingan Lainnya"`, centang deklarasi, dan klik **Ajukan Dokumen**.
  - **Ekspektasi:** Pengajuan berhasil masuk ke `/my-documents/in-progress` tanpa error penanda template yang hilang.
  > **Catatan Langkah 2.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 2.2 — Pejabat Struktural Cek Pemisahan Antrean & Filter Jabatan**
  - **Window & Akun:** Window C2 — `verifikator@politeknik.ac.id` / `password123`
  - **URL:** `/dosen/perlu-tindakan/tanda-tangan` → `/dosen/perlu-tindakan/acc` → `/dosen/perlu-tindakan/dari-mahasiswa`
  - **Aksi & Ekspektasi:**
    1. Cek `/dosen/perlu-tindakan/tanda-tangan` dan `/dosen/perlu-tindakan/acc`: pastikan `"Case 2 - Logbook Bimbingan Lainnya"` **TIDAK** masuk ke kedua halaman ini.
    2. Buka `/dosen/perlu-tindakan/dari-mahasiswa`: pastikan kartu `"Case 2 - Logbook Bimbingan Lainnya"` tampil dan filter dropdown jabatan default berada pada opsi yang menampilkan kartu tersebut (`Semua Jabatan` atau sesuai role).
  > **Catatan Langkah 2.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 2.3 — Uji Tombol Cepat `Tanda Tangani` Langsung dari Kartu**
  - **Window & Akun:** Window C2 — `verifikator@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa`
  - **Aksi:**
    1. Pada kartu `"Case 2 - Logbook Bimbingan Lainnya"`, klik tombol biru **Tanda Tangani** langsung di kartu (mengarah ke `?modal=signature-preview`).
    2. Pastikan modal **Pratinjau Hasil Tanda Tangan** otomatis terbuka, klik **Konfirmasi, lanjut ke PIN**, masukkan PIN **`123456`** → klik **Tanda Tangani**.
  - **Ekspektasi:** Dokumen selesai ditandatangani, tampil di `/dosen/riwayat` (`verifikator@`) dan `/my-documents/completed` (`mahasiswa@`).
  > **Catatan Langkah 2.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 2
- **Status Case 2:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🔀 CASE 3: Pengalihan ke Staff TU (`Alihkan ke TU`) dari Dosen

> **Tujuan:** Menguji skenario ketika dosen menilai dokumen mahasiswa sebenarnya harus diproses melalui alur resmi Staff TU (`Alihkan ke TU`), termasuk validasi modal alasan & chip `PILIH CEPAT`, perpindahan status ke `checking_staff`, dan pemeriksaan di loket Staff TU.

- [ ] **Langkah 3.1 — Mahasiswa Mengajukan `ACC-TA` Baru untuk Dialihkan**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/submissions/create`
  - **Aksi:** Pilih **`ACC-TA`**, pilih Dosen Tujuan **`Dr. Budi Santoso, M.T.`**, unggah `template_persetujuan_ta_jtik.pdf`, isi Perihal `"Case 3 - Alihkan ke TU"`, centang deklarasi, lalu klik **Ajukan Dokumen**.
  - **Ekspektasi:** Dokumen muncul di `/my-documents/in-progress` dan di antrean `Dari Mahasiswa` milik `budi.santoso@`.
  > **Catatan Langkah 3.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 3.2 — Dosen Mengalihkan Dokumen ke TU (Uji Validasi Kosong + `PILIH CEPAT`)**
  - **Window & Akun:** Window C1 — `budi.santoso@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa`
  - **Aksi:**
    1. Pada kartu `"Case 3 - Alihkan ke TU"`, klik tautan **Alihkan ke TU** (atau buka **Tinjau** lalu klik **Alihkan ke TU** di action bar bawah).
    2. Di modal *Alihkan ke TU*: coba klik **Alihkan** dalam keadaan catatan kosong → pastikan browser menahan submit.
    3. Klik salah satu chip **PILIH CEPAT** (mis. *"Memerlukan tanda tangan pejabat"*), pastikan textarea terisi otomatis dan **tidak terkunci** setelah percobaan submit kosong tadi, lalu klik **Alihkan**.
  - **Ekspektasi:** Muncul flash sukses pengalihan ke TU, dan `"Case 3 - Alihkan ke TU"` hilang dari antrean `Dari Mahasiswa` milik `budi.santoso@`.
  > **Catatan Langkah 3.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 3.3 — Cek Status di Mahasiswa & Tindak Lanjut di Loket Staff TU**
  - **Window & Akun:** Window A (`mahasiswa@politeknik.ac.id`) & Window B (`stafftu@politeknik.ac.id` serta cek juga `agus.setiawan@politeknik.ac.id`)
  - **URL:** `/my-documents/in-progress` (Mahasiswa) · `/staff/queue/needs-review` (Staff TU)
  - **Aksi & Ekspektasi:**
    1. **Window A (`mahasiswa@`)**: cek notifikasi & detail dokumen `"Case 3 - Alihkan ke TU"` — catatan `[Dialihkan ke TU oleh Dosen]` tampil dan status berada pada pemeriksaan Staff TU (`checking_staff`).
    2. **Window B (`stafftu@` & `agus.setiawan@`)**: cek lonceng notifikasi (*Dokumen Masuk dari Pengalihan Dosen*) dan buka `/staff/queue/needs-review` — cek apakah `"Case 3 - Alihkan ke TU"` muncul di tabel antrean **Perlu Diperiksa** untuk diproses lebih lanjut! *(Catatan penting: jika notifikasi masuk tetapi dokumen tidak terlihat di tabel `Perlu Diperiksa` Staff TU karena jenis dokumennya masih ber-`review_scope = 'dosen'`, catat sebagai **Tidak Sesuai** di bawah!)*
  > **Catatan Langkah 3.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 3
- **Status Case 3:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🚫 CASE 4: Uji PIN Salah & Penolakan Permanen oleh Dosen (`Tolak`)

> **Tujuan:** Memastikan salah input PIN saat menandatangani dokumen langsung dari mahasiswa tidak memutasi status, dan menguji tombol **Tolak** (beserta chip `PILIH CEPAT`) agar dokumen berhenti permanen.

- [ ] **Langkah 4.1 — Mahasiswa Mengajukan `ACC-TA` Baru untuk Case 4**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/submissions/create`
  - **Aksi:** Pilih **`ACC-TA`**, pilih Dosen Tujuan **`Dr. Budi Santoso, M.T.`**, unggah `template_persetujuan_ta_jtik.pdf`, isi Perihal `"Case 4 - PIN Salah dan Tolak"`, centang deklarasi, lalu klik **Ajukan Dokumen**.
  - **Ekspektasi:** Dokumen masuk ke `/my-documents/in-progress` dan tampil di `Dari Mahasiswa` milik `budi.santoso@`.
  > **Catatan Langkah 4.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 4.2 — Dosen Menguji PIN Salah (`000000`)**
  - **Window & Akun:** Window C1 — `budi.santoso@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa`
  - **Aksi:**
    1. Buka **Tinjau** pada `"Case 4 - PIN Salah dan Tolak"`.
    2. Klik **Tanda Tangani** → klik **Konfirmasi, lanjut ke PIN** → masukkan PIN salah **`000000`** → klik **Tanda Tangani**.
  - **Ekspektasi:** Muncul pesan error PIN salah, modal tidak lanjut ke sukses, dan setelah halaman di-refresh dokumen tetap menunggu tindakan di antrean `Dari Mahasiswa`.
  > **Catatan Langkah 4.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 4.3 — Dosen Melakukan Penolakan Permanen (`Tolak` + `PILIH CEPAT`)**
  - **Window & Akun:** Window C1 — `budi.santoso@politeknik.ac.id` / `password123`
  - **URL:** Masih di halaman detail `"Case 4 - PIN Salah dan Tolak"`
  - **Aksi:**
    1. Tutup modal PIN jika terbuka, lalu klik tombol merah **Tolak** di action bar bawah.
    2. Coba klik **Tolak Dokumen** dalam keadaan textarea alasan kosong → pastikan tertahan validasi wajib.
    3. Klik chip **PILIH CEPAT** (mis. *"Perlu perbaikan format"*), pastikan textarea terisi & tidak terkunci, lalu klik **Tolak Dokumen**.
  - **Ekspektasi:** Redirect ke `/dosen/perlu-tindakan/dari-mahasiswa`; dokumen hilang dari daftar menunggu dan masuk ke `/dosen/riwayat`.
  > **Catatan Langkah 4.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 4.4 — Verifikasi Status Ditolak di Akun Mahasiswa**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `/my-documents/revision` & `/my-documents/in-progress`
  - **Aksi & Ekspektasi:** Cek lonceng notifikasi (*Pengajuan Dokumen Ditolak*) dan buka detail `"Case 4 - PIN Salah dan Tolak"` — pastikan status tampil **Ditolak** secara permanen beserta alasan *"Perlu perbaikan format"*, dan tidak ada tombol unggah revisi.
  > **Catatan Langkah 4.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 4
- **Status Case 4:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🛡️ CASE 5: Uji Negatif Menyeluruh (Form Mahasiswa, Isolasi Lintas-Dosen, Toolbar & Route Guard)

> **Tujuan:** Menguji seluruh batas keamanan dan validasi negatif modul `langsung_dosen`: validasi form wajib & file tidak sah, isolasi antar-dosen (mencegah IDOR via URL langsung), filter/pencarian kosong, serta blokir rute lintas-role.

- [ ] **Langkah 5.1 — Uji Negatif Validasi Form Pengajuan Mahasiswa**
  - **Window & Akun:** Window A — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/submissions/create`
  - **Aksi & Ekspektasi:**
    1. **Submit field kosong:** Pilih **`ACC-TA`**, kosongkan **Dosen Tujuan**, kosongkan **Perihal**, jangan centang deklarasi kebenaran → coba klik **Ajukan Dokumen** (jika tertahan HTML5 atau server, pastikan error per-field seperti *Dosen tujuan wajib dipilih* / *Perihal pengajuan wajib diisi* / *Anda harus menyatakan kebenaran isi dokumen* muncul).
    2. **Upload file bukan PDF:** Pilih file gambar/non-PDF (mis. `public/assets/images/contoh-tanda-tangan-resmi.png`) → pastikan ditolak dengan pesan hanya format PDF yang didukung.
    3. **Upload PDF tanpa penanda `{{...}}` untuk `ACC-TA`:** Pilih `ACC-TA`, lalu unggah PDF tanpa penanda TA (mis. `storage/templates/template_bebas_pustaka_mandiri.pdf` atau PDF bebas lain) → tunggu hasil scan `/submissions/validate-upload`, pastikan muncul status error penanda wajib tidak ditemukan dan submit tidak meloloskan berkas tidak valid.
  > **Catatan Langkah 5.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 5.2 — Uji Isolasi Lintas-Dosen & Proteksi IDOR URL Langsung**
  - **Window & Akun:** Window A (`mahasiswa@politeknik.ac.id`) → Window C3 (`ratna.wulandari@politeknik.ac.id`)
  - **URL:** `/submissions/create` (Mahasiswa) · `/dosen/perlu-tindakan/dari-mahasiswa` (Dosen Lain)
  - **Aksi:**
    1. Di **Window A (`mahasiswa@`)**, buat 1 pengajuan `ACC-TA` valid (`template_persetujuan_ta_jtik.pdf`) berjudul `"Case 5 - Uji Isolasi Dosen"` dengan tujuan **`Dr. Budi Santoso, M.T.`**.
    2. Buka detailnya di `/my-documents/in-progress` untuk melihat **ID dokumen** pada URL (`/my-documents/{ID}`). *(Catat ID: `____`)*
    3. Di **Window C3 (`ratna.wulandari@politeknik.ac.id`)**: buka `/dosen/perlu-tindakan/dari-mahasiswa` → pastikan `"Case 5 - Uji Isolasi Dosen"` **TIDAK muncul** di daftarnya.
    4. Masih di **Window C3 (`ratna.wulandari@`)**, tembak langsung di address bar browser:
       - `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa/{ID}`
       - `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa/{ID}/pdf`
  - **Ekspektasi:** Kedua URL langsung mengembalikan halaman **404 / ditolak**, dokumen milik Dr. Budi Santoso tidak bocor ke dosen lain!
  > **Catatan Langkah 5.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 5.3 — Uji Toolbar Search, Filter, Urutkan & Empty State di `Dari Mahasiswa`**
  - **Window & Akun:** Window C1 — `budi.santoso@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa`
  - **Aksi:**
    1. Ketik `"Case 5"` di kolom pencarian → hanya kartu `"Case 5 - Uji Isolasi Dosen"` tampil.
    2. Ketik `"KODE_NGASAL_999"` → pastikan muncul empty state **`Tidak ada dokumen yang cocok.`**; lalu hapus pencarian.
    3. Uji ubah dropdown **Jabatan** dan **Urutkan** (`Terlama Menunggu`, `Terbaru Menunggu`, `No. Pengajuan`).
    4. *(Bersihkan antrean)*: Klik **Tinjau** pada `"Case 5 - Uji Isolasi Dosen"` dan tandatangani atau tolak agar antrean bersih kembali.
  - **Ekspektasi:** Pencarian, filter, urutan, dan empty state berfungsi mulus tanpa error konsol JS.
  > **Catatan Langkah 5.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 5.4 — Uji Keamanan Route Guard Lintas-Role**
  - **Window & Akun:** Window A (`mahasiswa@`) & Window C1 (`budi.santoso@`)
  - **Aksi & Ekspektasi:**
    1. Di **Window A (`mahasiswa@`)**, akses langsung `http://localhost:8000/dosen/perlu-tindakan/dari-mahasiswa` → harus ditolak/dialihkan ke `/dashboard` (tidak bisa melihat halaman dosen).
    2. Di **Window C1 (`budi.santoso@`)**, akses langsung `http://localhost:8000/submissions/create` dan `http://localhost:8000/my-documents/in-progress` → harus ditolak/dialihkan ke `/dosen/beranda`.
  > **Catatan Langkah 5.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

### 📝 Scorecard Case 5
- **Status Case 5:** `[ ] Lulus` / `[ ] Ada Kendala`
- **Temuan Tidak Sesuai (jika ada):** `...`

---

## 🏁 Rekap Akhir Modul 3

- **Status Keseluruhan Modul 3:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Ringkasan yang Sesuai:**
  - ...
- **Daftar Temuan / Bug untuk Diperbaiki (copy dari catatan langkah di atas):**
  1. `[Langkah X.Y - URL]` ...
  2. `[Langkah X.Y - URL]` ...
