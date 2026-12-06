# ✍️ MODUL 4: Runbook E2E Testing — Tanda Tangan Mandiri (*Self-Sign*)

Dokumen ini adalah panduan **klik-per-klik berurutan** khusus untuk menguji **Modul 4** (**Tanda Tangan Mandiri / *Self-Sign***) untuk peran **Mahasiswa** dan **Dosen**, termasuk pengaturan spesimen tanda tangan, pengaturan keamanan PIN 6 digit, alur wizard 3 tahap, pagination & filter arsip, verifikasi keaslian (kode `MND-` dan unggah PDF + uji *tampering*), serta seluruh *negative & security cases*.
- **Semua Case menggunakan aksi & pengajuan baru via UI** (akun *seeded* tetap aman karena uji *unconfigured state* memakai akun Mahasiswa baru hasil pendaftaran di `/register`).
- **Setiap langkah berdiri sendiri (*self-contained*):** selalu mencantumkan **Window & Akun Login**, **URL**, **Aksi Detail**, **Ekspektasi**, dan **kolom Catatan** langsung di bawah langkahnya.

---

## ⚙️ Persiapan 1 Menit Sebelum Mulai

1. Pastikan server berjalan:
   ```bash
   php -S localhost:8000 -t public
   ```
2. Siapkan **Window/Profil Browser terpisah** agar sesi tidak saling menimpa:

| Window | Peran | Email / Akun Login | Password | PIN Awal | Kegunaan di Modul 4 |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Window A1** | **Mahasiswa (Seeded TI)** | `mahasiswa@politeknik.ac.id` *(atau NIM `4332301001`)* | `password123` | `123456` | Case 1 (Happy Path), Case 4 (Pagination >4 & Arsip), Case 5 (Ubah TTD & PIN), Case 6, Case 7 |
| **Window A2** | **Mahasiswa Baru (Register)** | *Daftar baru di `/register` saat Case 2* (mis. `selfsign.baru@politeknik.ac.id`) | `password123` | *Belum ada → dibuat di Case 2* | Case 2 (*Unconfigured* → setup bertahap TTD & PIN) & Case 9 (Uji IDOR Download/Detail) |
| **Window C1** | **Dosen (JTIK)** | `budi.santoso@politeknik.ac.id` | `password123` | `123456` | Case 3 (Dosen Self-Sign & `/dosen/riwayat`) & Case 9 (Cross-Role Guard) |
| **Window B / E** | **Staff TU / Master Admin** | `stafftu@politeknik.ac.id` / `admin@politeknik.ac.id` | `password123` | — | Case 9 (Verifikasi Staff TU & Admin diblokir dari endpoint Self-Sign) |
| **Window D** | **Publik (Tanpa Login)** | *Incognito / Guest* | — | — | Case 1, Case 3, Case 8 (Verifikasi Kode `MND-...`, Unggah PDF Asli, & Uji Tamper di `/verification`) |

3. **Panduan Praktis Menyiapkan Berkas Uji Negatif** *(hanya 2 menit, tidak perlu ubah kode)*:
   - **PDF Valid Berpenanda:** Gunakan `storage/templates/template_bebas_pustaka_mandiri.pdf` (sudah memuat `{{ttd_saya}}` dan `{{qr_verifikasi}}`).
   - **PDF Tanpa Penanda:** Gunakan PDF bebas tanpa teks `{{ttd_saya}}` / `{{qr_verifikasi}}` (misalnya `storage/templates/template_surat_aktif.pdf`, atau buat 1 halaman kosong dari Word / Chrome *Print → Save as PDF* bernama `kosong.pdf`).
   - **PDF Hanya 1 Penanda (Opsional tambahan Case 6):** Buat dokumen Word/Docs 1 halaman yang hanya berisi tulisan `{{ttd_saya}}` tanpa `{{qr_verifikasi}}` → *Export/Save as PDF* (`hanya_ttd.pdf`).
   - **File Non-PDF:** File gambar `.png`/`.jpg` apa saja (mis. `public/assets/images/contoh-tanda-tangan-resmi.png`) atau `.txt` yang diganti/tetap berekstensi aslinya.
   - **PDF / Gambar Ukuran Besar (> 10 MB untuk PDF, > 2 MB untuk Gambar TTD):** Bisa menyalin/menggabungkan gambar besar beresolusi tinggi atau menyiapkan 1 file PDF > 10 MB & 1 gambar PNG/JPG > 2 MB.
   - **PDF Ber-Password / Rusak:** Ekspor PDF terenkripsi kata sandi, atau buat file teks biasa lalu ubah ekstensinya menjadi `.pdf` (`rusak.pdf`) untuk menguji error pemindaian server.
   - **PDF Bertanda Tangan yang Dimodifikasi (*Tampered* untuk Case 8):** Ambil PDF hasil unduhan Case 1 (`MND-2026-xxxx`), buka di Chrome/Preview lalu lakukan *Print → Save as PDF* (atau buka dengan editor PDF/Notepad++ dan tambahkan 1 spasi di komentar akhir tanpa merusak teks `MND-2026-xxxx`), simpan sebagai `tampered_case1.pdf`.

---

## 📊 Daftar 9 Case di Modul 4

| Case | Jenis | Skenario | Akun Utama | Status |
| :--- | :---: | :--- | :--- | :---: |
| **Case 1** | Positive | Mahasiswa Happy Path (`MND-...`), Unduh, `/my-documents/self-signed`, & Verifikasi Publik (Kode & Upload PDF) | `mahasiswa@politeknik.ac.id` | ⬜ |
| **Case 2** | Positive | Mahasiswa *Unconfigured* (`/register`) → Blokir Wizard → Setup Parsial TTD Kanvas → Ganti Upload Gambar → Buat PIN → TTD Pertama | Akun Register Baru (`/register`) | ⬜ |
| **Case 3** | Positive | Dosen Self-Sign (`/dosen/tanda-tangan-sendiri`), `/dosen/riwayat`, & Verifikasi Publik Penandatangan Dosen | `budi.santoso@politeknik.ac.id` | ⬜ |
| **Case 4** | Edge | Pagination `Riwayat Terbaru` (> 4 dokumen / 4 baris per halaman) & Filter Pencarian/Periode di `/my-documents/self-signed` | `mahasiswa@politeknik.ac.id` | ⬜ |
| **Case 5** | Edge | Pengaturan Ubah TTD (Validasi Format & > 2 MB) & Ubah PIN (PIN Lama Salah, PIN Lemah `111111`, PIN Sama, PIN Baru Berlaku) | `mahasiswa@` & `budi.santoso@` | ⬜ |
| **Case 6** | Negative | Validasi Upload Wizard: Non-PDF, PDF > 10 MB, PDF Rusak/Password, Tanpa Penanda & Hanya 1 Penanda | `mahasiswa@politeknik.ac.id` | ⬜ |
| **Case 7** | Negative | Validasi Modal PIN (< 6 Digit, Checkbox Hukum Unchecked, PIN Salah) & Akses Paksa Step 2/3 Tanpa Draft (`new=1`) | `mahasiswa@politeknik.ac.id` | ⬜ |
| **Case 8** | Negative | Verifikasi Publik Gagal (`not_found`), Upload PDF Mentah, & Upload PDF Hasil Modifikasi (*Tampered* / `Isi berkas berbeda`) | Window D (Publik `/verification`) | ⬜ |
| **Case 9** | Security | Isolasi Role (Mahasiswa ↔ Dosen ↔ Staff TU ↔ Admin) & Uji IDOR `/my-documents/{id}` / `/documents/download/{id}` | Lintas Akun | ⬜ |

---

## ✅ CASE 1: Mahasiswa Happy Path (*Self-Sign* Lengkap + Verifikasi Publik)

> **Tujuan:** Memastikan akun Mahasiswa yang sudah memiliki TTD & PIN dapat mengunggah PDF berpenanda, memeriksa pratinjau penempatan otomatis `{{ttd_saya}}` & `{{qr_verifikasi}}`, mengonfirmasi PIN, mengunduh dokumen ber-kode `MND-YYYY-XXXX`, melihatnya di arsip, serta memverifikasinya secara publik lewat kode maupun unggah berkas PDF.

- [ ] **Langkah 1.1 — Buka Beranda *Tanda Tangan Sendiri* (`Configured State`)**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id` / `password123`
  - **URL:** `http://localhost:8000/self-sign`
  - **Aksi:**
    1. Login sebagai `mahasiswa@politeknik.ac.id`, lalu klik menu **Tanda Tangan Sendiri** (`/self-sign`).
    2. Periksa panel kiri (`Cara kerja` 3 langkah & `Riwayat Terbaru`) serta kartu kanan `Tanda Tangan Saya`.
  - **Ekspektasi:**
    - Banner peringatan kuning/oranye **TIDAK tampil**.
    - Tombol CTA **Ajukan Dokumen** di kanan atas aktif dan mengarah ke `/self-sign/create`.
    - Kartu kanan `Tanda Tangan Saya` menampilkan spesimen gambar tanda tangan aktif serta tombol **Ubah Tanda Tangan** dan **Ubah PIN**.
  > **Catatan Langkah 1.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.2 — Tahap 1 Wizard (`Unggah PDF` Berpenanda Valid)**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id`
  - **URL:** `http://localhost:8000/self-sign/create`
  - **Aksi:**
    1. Klik tombol **Ajukan Dokumen**. Pastikan stepper menampilkan Tahap 1 (**Unggah PDF**) aktif, tombol **Lanjut ke Konfirmasi PIN** awalnya abu-abu nonaktif (`disabled`), dan sidebar kanan menampilkan **Tips posisi tanda tangan** (`{{ttd_saya}}` & `{{qr_verifikasi}}`) serta **Ketentuan berkas** (`Format PDF, maksimal 10 MB.` & `Berkas tidak dilindungi kata sandi.`).
    2. Klik area dropzone (`Tarik & lepas berkas PDF di sini, atau Pilih Berkas`) lalu pilih `storage/templates/template_bebas_pustaka_mandiri.pdf` *(atau tarik langsung ke dropzone)*.
    3. Tunggu beberapa saat sampai proses pemindaian `/self-sign/upload` selesai.
  - **Ekspektasi:**
    - Dropzone berganti menjadi kartu berkas PDF dengan ukuran & jumlah halaman.
    - Badge berubah dari *"Memeriksa penanda dokumen..."* menjadi hijau **Berkas sesuai** dengan teks catatan **`Penanda {{ttd_saya}} dan {{qr_verifikasi}} terdeteksi.`**.
    - Tombol **Lanjut ke Konfirmasi PIN** berubah aktif berwarna biru-teal (`#0C7D9E`).
  > **Catatan Langkah 1.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.3 — Tahap 2 Wizard (`Pratinjau dokumen` & `Konfirmasi PIN`)**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id` (PIN: `123456`)
  - **URL:** `http://localhost:8000/self-sign/create?step=2`
  - **Aksi:**
    1. Klik **Lanjut ke Konfirmasi PIN**.
    2. Periksa banner status di atas viewer PDF dan isi pratinjau PDF di dalam iframe (`pdfFrameStep2`).
    3. Klik tombol **Konfirmasi & Tandatangani** untuk membuka modal **Konfirmasi PIN Tanda Tangan**.
    4. Pastikan nama berkas dan nama penandatangan tampil di kotak ringkasan modal, serta checkbox pernyataan *"Saya menyatakan menandatangani dokumen ini atas nama sendiri dan memahami bahwa ini bukan tanda tangan pejabat institusi."* tercentang.
    5. Ketik PIN 6 digit **`123456`**, lalu klik **Proses Tanda Tangan**.
  - **Ekspektasi:**
    - Di Step 2, tampil banner hijau **Penanda Posisi Otomatis Terdeteksi** (`Pratinjau Bertanda Tangan`) yang menyebut halaman `{{ttd_saya}}` dan `{{qr_verifikasi}}`, serta viewer PDF sudah menampilkan pratinjau berkas yang dibubuhi spesimen tanda tangan dan QR.
    - Setelah klik **Proses Tanda Tangan**, muncul indikator loading singkat, modal tertutup, dan halaman berpindah ke Tahap 3 (**Selesai**).
  > **Catatan Langkah 1.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.4 — Tahap 3 (`Selesai`), Salin Kode/Tautan, & Unduh Hasil**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id`
  - **URL:** `http://localhost:8000/self-sign/create?step=3&code=MND-...`
  - **Aksi:**
    1. Periksa pesan sukses **`Dokumen berhasil ditandatangani`** dan tautan `Ditandatangani Sendiri.` di bawahnya.
    2. Pada kartu kanan **Detail dokumen**: catat **Nomor dokumen** (format `MND-2026-xxxx`), cek waktu **Ditandatangani**, nama **Penandatangan**, dan status badge hijau **Dokumen asli**. *(Catat Kode `MND`: `________________`)*
    3. Klik ikon Salin di samping nomor dokumen, lalu klik **Salin Tautan Verifikasi** (pastikan teks berubah sementara menjadi **`Tautan Verifikasi Tersalin!`**).
    4. Klik **Unduh Dokumen** dan buka file PDF hasil unduhan di viewer PDF lokal/Chrome.
  - **Ekspektasi:**
    - File PDF terunduh utuh (tidak 0 KB/corrupt), spesimen tanda tangan Mahasiswa dan QR code verifikasi menempel rapi menggantikan posisi `{{ttd_saya}}` & `{{qr_verifikasi}}` tanpa teks mentah `{{...}}` yang masih tertinggal.
  > **Catatan Langkah 1.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 1.5 — Cek `Riwayat Terbaru`, Arsip `/my-documents/self-signed`, & Verifikasi Publik (Kode + Upload PDF)**
  - **Window & Akun:** Window A1 (`mahasiswa@`) & Window D (Publik tanpa login)
  - **URL:** `/self-sign` · `/my-documents/self-signed` · `http://localhost:8000/verification`
  - **Aksi & Ekspektasi:**
    1. **Di Window A1 (`/self-sign`):** dokumen `template_bebas_pustaka_mandiri.pdf` dengan nomor `MND-2026-xxxx` tampil di baris teratas tabel `Riwayat Terbaru`; ikon **Unduh** dan ikon **Verifikasi** berfungsi.
    2. **Di Window A1 (`/my-documents/self-signed`):** dokumen tampil di tabel **Ditandatangani Sendiri**; catat ID dokumen dari link tombol **Lihat Detail** (`/my-documents/{ID}` atau `/documents/download/{ID}` — *simpan `{ID}` untuk Case 9: `______`*). Buka halaman detail `/my-documents/{ID}` untuk memastikan pratinjau PDF tampil.
    3. **Di Window D (Publik `/verification` — Tab `Kode verifikasi`):** tempel/masukkan kode `MND-2026-xxxx` → klik **Verifikasi Dokumen**. Harus tampil **`Dokumen asli`** dengan badge biru **`Tanda Tangan Mandiri`** dan keterangan *"Berkas ini terdaftar di sistem dan isinya belum diubah sejak ditandatangani."*
    4. **Di Window D (Publik `/verification` — Tab `Unggah PDF`):** klik **Browse**, pilih **file PDF hasil unduhan dari Langkah 1.4**, lalu klik **Verifikasi Dokumen** (tanpa mengetik kode manual!). Harus tampil badge hijau **`Berkas selesai diperiksa`** dan status **`Dokumen asli`** (`Tanda Tangan Mandiri`).
  > **Catatan Langkah 1.5:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🆕 CASE 2: Mahasiswa *Unconfigured* (`/register`) → Setup Bertahap TTD & PIN + Transisi State

> **Tujuan:** Menguji guard sistem saat pengguna belum memiliki TTD dan/atau PIN, alur setup parsial (sudah punya TTD tapi belum punya PIN), serta pembuatan TTD lewat **Kanvas** lalu diperbarui via **Unggah Gambar** pada akun baru non-seeded.

- [ ] **Langkah 2.1 — Daftar Akun Mahasiswa Baru di `/register` & Login**
  - **Window & Akun:** Window A2 — Incognito / Profil Browser ke-2 (Guest → Akun Baru)
  - **URL:** `http://localhost:8000/register`
  - **Aksi:**
    1. Buka `/register`, isi data Mahasiswa baru yang unik:
       - Nama Lengkap: `Uji Mandiri Baru`
       - NIM: `4332309901` *(jika sudah dipakai, ganti angka belakang)*
       - Program Studi: pilih salah satu prodi aktif (mis. `Teknik Informatika`)
       - Alamat Email Kampus: `ujimandiri.01@politeknik.ac.id`
       - Kata Sandi & Konfirmasi: `password123`
    2. Submit form, lalu jika diarahkan ke `/login`, masuk dengan akun yang baru didaftarkan.
  - **Ekspektasi:** Akun berhasil terdaftar dan masuk ke `/dashboard` Mahasiswa sebagai pengguna baru tanpa riwayat dokumen & tanpa TTD/PIN.
  > **Catatan Langkah 2.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 2.2 — Cek State *Unconfigured* Total (`Belum Ada TTD & Belum Ada PIN`)**
  - **Window & Akun:** Window A2 — `ujimandiri.01@politeknik.ac.id`
  - **URL:** `http://localhost:8000/self-sign` dan uji tembak `http://localhost:8000/self-sign/create`
  - **Aksi & Ekspektasi:**
    1. Buka `/self-sign`: pastikan tampil banner peringatan berteks **`Atur tanda tangan dan PIN Anda terlebih dahulu sebelum menandatangani dokumen.`** dengan tombol **`Atur Tanda Tangan`** (mengarah ke `/settings/signature`).
    2. Di kartu kanan `Tanda Tangan Saya`: pastikan tampil placeholder **`Belum ada tanda tangan`** dan tombol **`Atur Sekarang`**.
    3. Di `Riwayat Terbaru`: pastikan tampil empty state **`Belum ada dokumen yang ditandatangani.`**
    4. Coba klik tombol **Ajukan Dokumen** atau ketik langsung di address bar `http://localhost:8000/self-sign/create` → harus **ditolak/dialihkan kembali ke `/self-sign`** dengan pesan flash warning *"Anda belum mengatur Tanda Tangan atau PIN keamanan. Silakan atur terlebih dahulu."*
  > **Catatan Langkah 2.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 2.3 — Atur Tanda Tangan via Kanvas (`Gambar langsung`) → Cek State Parsial (`TTD Ada, PIN Belum`)**
  - **Window & Akun:** Window A2 — `ujimandiri.01@politeknik.ac.id`
  - **URL:** `http://localhost:8000/settings/signature` → `http://localhost:8000/self-sign`
  - **Aksi:**
    1. Klik tombol **`Atur Tanda Tangan`** pada banner (atau `Atur Sekarang`) menuju `/settings/signature`.
    2. Pastikan kartu kanan menampilkan status `Tanda tangan: Belum diatur` & `PIN: Belum diatur`, plus catatan *"Setelah menyimpan tanda tangan, Anda akan membuat PIN."*
    3. Pada tab **`Gambar langsung`**, coba klik **Simpan Tanda Tangan** saat kanvas masih kosong terlebih dahulu (pastikan tidak tersimpan kosong/tampil peringatan), lalu gambar goresan tanda tangan di atas garis panduan (uji tombol **Hapus** kanvas bekerja, gambar ulang lagi), lalu klik **Simpan Tanda Tangan**.
    4. Setelah muncul notifikasi sukses **`Spesimen tanda tangan digital berhasil disimpan!`**, buka kembali `/self-sign` dan coba akses `/self-sign/create`.
  - **Ekspektasi:**
    - Kartu kanan `Tanda Tangan Saya` di `/self-sign` kini menampilkan gambar TTD hasil kanvas dan tombol `Ubah Tanda Tangan` + **`Buat PIN`**.
    - Banner peringatan masih muncul dengan teks kontekstual baru: **`Buat PIN keamanan 6 digit terlebih dahulu sebelum menandatangani dokumen.`** dan tombol **`Buat PIN`** (mengarah ke `/settings/pin`).
    - Akses ke `/self-sign/create` masih terblokir karena PIN belum dibuat!
  > **Catatan Langkah 2.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 2.4 — Ganti TTD via `Unggah gambar` (PNG/JPG), Buat PIN Pertama, & Lakukan Self-Sign Pertama**
  - **Window & Akun:** Window A2 — `ujimandiri.01@politeknik.ac.id`
  - **URL:** `/settings/signature` → `/settings/pin` → `/self-sign` → `/self-sign/create`
  - **Aksi:**
    1. Klik **Ubah Tanda Tangan** (`/settings/signature`), pilih tab **`Unggah gambar`**, unggah `public/assets/images/contoh-tanda-tangan-resmi.png` (cek pratinjau & label `Gambar sesuai`), lalu klik **Simpan Tanda Tangan**.
    2. Klik tombol **`Buat PIN`** di `/self-sign` menuju `/settings/pin`. Pastikan halaman menampilkan judul **`Buat PIN baru`** **TANPA** kolom `PIN saat ini` (karena baru pertama kali buat PIN).
    3. Masukkan PIN baru `246810` dan konfirmasi `246810` → klik simpan.
    4. Kembali ke `/self-sign` lalu jalankan 1 kali tanda tangan mandiri dengan `template_bebas_pustaka_mandiri.pdf` memakai PIN `246810`.
  - **Ekspektasi:**
    - Banner peringatan di `/self-sign` **hilang sepenuhnya** setelah TTD & PIN lengkap.
    - `/self-sign/create` kini dapat dibuka dan dokumen pertama milik akun baru berhasil ditandatangani (`MND-...`) menggunakan spesimen gambar terbaru dan PIN `246810`.
  > **Catatan Langkah 2.4:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 👨‍🏫 CASE 3: Dosen *Self-Sign* (`/dosen/tanda-tangan-sendiri`) & Sinkronisasi `/dosen/riwayat`

> **Tujuan:** Memastikan peran **Dosen** memiliki modul Tanda Tangan Sendiri terpisah lengkap dari wizard 3 tahap, pagination/tabel di `/dosen/tanda-tangan-sendiri`, pencatatan di audit `/dosen/riwayat`, hingga verifikasi publik atas nama Dosen.

- [ ] **Langkah 3.1 — Buka `/dosen/tanda-tangan-sendiri` & Jalankan Wizard 3 Tahap Dosen**
  - **Window & Akun:** Window C1 — `budi.santoso@politeknik.ac.id` / `password123` (PIN: `123456`)
  - **URL:** `http://localhost:8000/dosen/tanda-tangan-sendiri` → `http://localhost:8000/dosen/tanda-tangan-sendiri/create`
  - **Aksi:**
    1. Login sebagai `budi.santoso@politeknik.ac.id`, buka menu **Tanda Tangan Sendiri** (`/dosen/tanda-tangan-sendiri`).
    2. Pastikan kartu kanan menampilkan spesimen TTD Dosen (`Dr. Budi Santoso, M.T.`) dan klik **Ajukan Dokumen**.
    3. Di Step 1, unggah `storage/templates/template_bebas_pustaka_mandiri.pdf`, tunggu badge **Berkas sesuai**, lalu klik **Lanjut ke Konfirmasi PIN**.
    4. Di Step 2, pastikan pratinjau PDF menempelkan tanda tangan **Dr. Budi Santoso, M.T.** & QR, klik **Konfirmasi & Tandatangani**, masukkan PIN **`123456`**, dan klik **Proses Tanda Tangan**.
  - **Ekspektasi:**
    - Pindah ke Step 3 **Selesai** dengan nomor dokumen `MND-2026-xxxx` dan penandatangan `Dr. Budi Santoso, M.T.`. *(Catat Kode `MND` Dosen: `________________`)*
    - Klik **Unduh Dokumen** dan pastikan file PDF terunduh valid dengan spesimen TTD & identitas Dr. Budi Santoso.
  > **Catatan Langkah 3.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 3.2 — Cek `Riwayat Terbaru` Dosen, `/dosen/riwayat` (Pencarian & Periode), & Verifikasi Publik**
  - **Window & Akun:** Window C1 (`budi.santoso@`) & Window D (Publik `/verification`)
  - **URL:** `/dosen/tanda-tangan-sendiri` · `/dosen/riwayat` · `/verification`
  - **Aksi & Ekspektasi:**
    1. Di **Window C1 (`/dosen/tanda-tangan-sendiri`):** dokumen baru muncul di `Riwayat Terbaru` beserta tombol **Unduh** dan **Verifikasi**. Pastikan juga klik link `Riwayat Terbaru.` di Step 3 (atau `Lihat semua`) mengarah ke `/dosen/tanda-tangan-sendiri` / `/dosen/riwayat`.
    2. Di **Window C1 (`/dosen/riwayat`):** pastikan dokumen *self-sign* milik Dr. Budi Santoso tercatat dengan status badge hijau **`Ditandatangani`** dan kode `MND-2026-xxxx`. Uji ketik kode `MND-` tersebut di kolom pencarian (`Cari nama dokumen atau kode pengajuan`) dan ganti dropdown **Periode** (`30 Hari Terakhir` → `Semua`) untuk memastikan filter berjalan benar.
    3. Di **Window D (`/verification`):** cek kode `MND-2026-xxxx` milik Dosen (dan/atau unggah PDF unduhan Langkah 3.1) → harus tampil **`Dokumen asli`** (`Tanda Tangan Mandiri`) dengan penandatangan **Dr. Budi Santoso, M.T.**
  > **Catatan Langkah 3.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 📄 CASE 4: *Edge Case* — Pagination `Riwayat Terbaru` (> 4) & Filter Arsip `/my-documents/self-signed`

> **Tujuan:** Menguji batas paginasi 4 item per halaman di `/self-sign` serta fungsi filter pencarian, jenis dokumen, dan periode di `/my-documents/self-signed`.

- [ ] **Langkah 4.1 — Buat Total ≥ 5 Dokumen Mandiri di Akun `mahasiswa@`**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id` (PIN: `123456`)
  - **URL:** `http://localhost:8000/self-sign/create`
  - **Aksi:**
    1. Dari Step 3 Case 1 (atau dari `/self-sign`), klik **Tandatangani Dokumen Lain** (`/self-sign/create?step=1&new=1`) — pastikan state wizard bersih kembali ke dropzone kosong!
    2. Ulangi pengajuan self-sign sebanyak **4 kali lagi** menggunakan `template_bebas_pustaka_mandiri.pdf` *(boleh menyalin file dengan nama berbeda seperti `mandiri_2.pdf`, `mandiri_3.pdf`, `mandiri_4.pdf`, `mandiri_5.pdf` agar mudah dibedakan saat filter)* sehingga total dokumen *self-sign* `mahasiswa@` minimal **5 dokumen**.
  - **Ekspektasi:** Setiap pengajuan menghasilkan nomor `MND-2026-xxxx` unik yang berbeda satu sama lain; klik `Tandatangani Dokumen Lain` selalu mereset form ke Step 1 kosong tanpa membawa draft lama.
  > **Catatan Langkah 4.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 4.2 — Uji Pagination 4 Baris/Halaman di `/self-sign` & Filter di `/my-documents/self-signed`**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id`
  - **URL:** `/self-sign` → `/my-documents/self-signed`
  - **Aksi & Ekspektasi:**
    1. Buka `/self-sign`: pastikan tabel `Riwayat Terbaru` menampilkan maksimal **4 dokumen** di halaman 1 dan kontrol pagination muncul (`page=2`). Klik halaman `2` (`/self-sign?page=2`) → dokumen ke-5 muncul dan catatan jumlah menampilkan total yang benar.
    2. Klik **`Lihat semua`** menuju `/my-documents/self-signed`.
    3. Ketik nama file (mis. `mandiri_3`) atau kode `MND-` tertentu di input pencarian `Cari nama dokumen atau kode pengajuan` lalu tekan Enter → hanya baris yang cocok tampil.
    4. Uji ubah pill/dropdown **Periode**: **`Semua`** vs **`30 hari terakhir`** (dokumen baru tetap tampil) vs **`Lebih lama`** (dokumen yang baru dibuat hari ini tidak tampil / muncul empty state *"Belum ada dokumen yang ditandatangani sendiri."*). Kembalikan ke `Semua`.
  > **Catatan Langkah 4.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🔐 CASE 5: *Edge Case* — Pengaturan Ubah TTD & Ubah PIN + Aturan Keamanan PIN/Upload

> **Tujuan:** Menguji semua aturan validasi pengubahan spesimen tanda tangan (format file & batas 2 MB) dan pengubahan PIN 6 digit (PIN lama salah, PIN lemah/berulang, konfirmasi beda, PIN baru sama dengan PIN lama) serta memverifikasi PIN baru langsung dipakai saat *signing*.

- [ ] **Langkah 5.1 — Uji Validasi Negatif Upload Gambar TTD di `/settings/signature`**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id`
  - **URL:** `http://localhost:8000/settings/signature`
  - **Aksi & Ekspektasi:**
    1. Pilih tab **`Unggah gambar`**.
    2. Coba unggah file **bukan gambar** (mis. file `.pdf` atau `.txt`) ke input tanda tangan dan klik **Simpan Tanda Tangan** → harus ditolak (oleh browser `accept` atau server: *"Format berkas tidak didukung. Harap unggah gambar PNG atau JPG/JPEG."*).
    3. Coba unggah gambar PNG/JPG berukuran **> 2 MB** → harus ditolak dengan pesan batas ukuran maksimal 2 MB (`Ukuran berkas melebihi batas maksimal 2MB.`).
  > **Catatan Langkah 5.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 5.2 — Uji Aturan Validasi Ubah PIN di `/settings/pin`**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id` (PIN saat ini: `123456`)
  - **URL:** `http://localhost:8000/settings/pin`
  - **Aksi & Ekspektasi:** *(Uji skenario berikut secara berurutan; setiap gagal tidak boleh mengubah PIN lama)*
    1. **PIN saat ini salah:** Isi `PIN saat ini` = `999999`, `PIN baru` = `654321`, `Konfirmasi PIN` = `654321` → Simpan. Harus ditolak dengan error inline pada kotak PIN lama: **`PIN tidak sesuai.`**
    2. **PIN berulang/terlalu mudah:** Isi `PIN saat ini` = `123456`, `PIN baru` = `111111`, `Konfirmasi PIN` = `111111` → Simpan. Harus ditolak dengan peringatan **`PIN terlalu mudah ditebak. Silakan gunakan kombinasi angka yang lebih aman.`**
    3. **Konfirmasi PIN tidak cocok:** Isi `PIN saat ini` = `123456`, `PIN baru` = `654321`, `Konfirmasi PIN` = `654320` → Simpan. Harus ditolak dengan **`Konfirmasi PIN tidak cocok dengan PIN baru.`**
    4. **PIN baru sama dengan PIN lama:** Isi `PIN saat ini` = `123456`, `PIN baru` = `123456`, `Konfirmasi PIN` = `123456` → Simpan. Harus ditolak dengan **`PIN baru tidak boleh sama dengan PIN saat ini.`**
  > **Catatan Langkah 5.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 5.3 — Ubah PIN Sukses (`123456` → `258025`) & Uji Pakai PIN Baru, Lalu Kembalikan ke `123456`**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id` (dan opsional ulangi cek cepat `/dosen/pengaturan/keamanan-pin` di Window C1 untuk memastikan tampilan Dosen konsisten)
  - **URL:** `/settings/pin` → `/self-sign/create` → `/settings/pin`
  - **Aksi:**
    1. Di `/settings/pin`: isi `PIN saat ini` = `123456`, `PIN baru` = `258025`, `Konfirmasi PIN` = `258025` → Simpan. Pastikan flash sukses **`PIN keamanan 6-digit Anda berhasil diperbarui!`**.
    2. Buka `/self-sign/create`, unggah `template_bebas_pustaka_mandiri.pdf` → Step 2 → Modal PIN: coba masukkan PIN lama **`123456`** (harus ditolak: **`PIN yang Anda masukkan salah.`**!), lalu masukkan PIN baru **`258025`** → dokumen berhasil ditandatangani.
    3. *(Opsional pemulihan agar akun tetap standar)*: Kembali ke `/settings/pin` dan ubah PIN dari `258025` kembali ke **`123456`** agar pengujian modul lain tetap konsisten.
  - **Ekspektasi:** Perubahan PIN langsung membatalkan PIN lama dan mengaktifkan PIN baru pada proses tanda tangan mandiri.
  > **Catatan Langkah 5.3:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🚫 CASE 6: *Negative Case* — Validasi Berkas & Penanda Variabel PDF di Wizard

> **Tujuan:** Memastikan seluruh jenis berkas bermasalah tertolak di Tahap 1 wizard (`/self-sign/create` dan `/dosen/tanda-tangan-sendiri/create`) tanpa bisa meloloskan pengguna ke Tahap 2.

- [ ] **Langkah 6.1 — Uji File Non-PDF & File PDF > 10 MB**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id`
  - **URL:** `http://localhost:8000/self-sign/create`
  - **Aksi & Ekspektasi:**
    1. **Non-PDF:** Tarik & lepas *(drag & drop)* file gambar `.png`/`.jpg` atau `.txt` ke area dropzone. Harus langsung ditolak dengan alert **`Hanya berkas berformat PDF yang diperbolehkan.`** dan dropzone tidak menerima berkas tersebut.
    2. **PDF > 10 MB:** Pilih file PDF berukuran > 10 MB (bila ada). Harus ditolak dengan alert **`Ukuran berkas melebihi batas maksimal 10 MB.`** dan tombol **Lanjut ke Konfirmasi PIN** tetap nonaktif.
  > **Catatan Langkah 6.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 6.2 — Uji PDF Tanpa Penanda, PDF Hanya 1 Penanda, & PDF Rusak/Terproteksi Password**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id`
  - **URL:** `http://localhost:8000/self-sign/create`
  - **Aksi & Ekspektasi:** *(Untuk setiap berkas, tunggu respons server `/self-sign/upload`)*
    1. **PDF tanpa kedua penanda** (`storage/templates/template_surat_aktif.pdf` atau `kosong.pdf`): badge berubah merah **`Berkas tidak valid`**, catatan error merah muncul menyebut penanda yang tidak ditemukan (`Dokumen wajib memuat variabel {{ttd_saya}} dan {{qr_verifikasi}}.`), dan tombol **Lanjut ke Konfirmasi PIN** **tetap terkunci/abu-abu**.
    2. **PDF hanya memuat salah satu penanda** (`hanya_ttd.pdf` yang hanya berisi `{{ttd_saya}}` tanpa `{{qr_verifikasi}}`): tetap harus ditolak (`Berkas tidak valid` — menyebut `{{qr_verifikasi}}` tidak ditemukan) karena **keduanya wajib ada**.
    3. **PDF terproteksi password atau rusak** (`rusak.pdf`): badge menjadi merah **`Gagal memindai berkas`** atau **`Berkas tidak valid`** dengan pesan teknis gagal memindai; tombol Lanjut tetap terkunci.
    4. Klik ikon tempat sampah merah (**Hapus berkas**) → kartu berkas bersih kembali ke dropzone kosong awal; lalu klik **Ganti berkas** dan pilih PDF valid untuk memastikan wizard pulih normal.
  > **Catatan Langkah 6.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## ❌ CASE 7: *Negative Case* — Modal PIN, Checkbox Hukum, & Bypass Step Wizard

> **Tujuan:** Menguji seluruh guard klien & server pada Modal Konfirmasi PIN serta mencegah akses paksa ke Step 2 atau endpoint `/self-sign/sign` tanpa draft PDF yang terunggah.

- [ ] **Langkah 7.1 — Uji Validasi Modal PIN (< 6 Digit, Checkbox Unchecked, & PIN Salah)**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id` (PIN aktif: `123456`)
  - **URL:** `http://localhost:8000/self-sign/create` (lanjutkan upload PDF valid ke Step 2)
  - **Aksi & Ekspektasi:**
    1. Di Step 2, klik **Konfirmasi & Tandatangani** untuk membuka Modal PIN.
    2. **PIN kurang dari 6 digit:** ketik hanya 3 angka (`123`) → klik **Proses Tanda Tangan**. Modal tidak boleh submit dan tampil kotak error merah: **`Silakan masukkan 6 digit PIN keamanan Anda.`**
    3. **Checkbox pernyataan hukum dilepas:** isi 6 angka (`123456`), lalu **klik kotak centang** pernyataan *"Saya menyatakan menandatangani dokumen ini atas nama sendiri..."* hingga tidak tercentang → klik **Proses Tanda Tangan**. Harus ditolak dengan error **`Harap centang pernyataan persetujuan terlebih dahulu.`**
    4. **PIN 6 digit salah:** centang kembali pernyataan hukum, isi PIN **`000000`** → klik **Proses Tanda Tangan**. Server membalas error merah **`PIN yang Anda masukkan salah.`**; modal tetap terbuka dan tidak ada dokumen baru tercatat di `/self-sign`.
    5. Klik **Lupa PIN?** di dalam modal → pastikan mengarah ke `/settings/pin` (dan untuk Dosen di `/dosen/tanda-tangan-sendiri/create` mengarah ke `/dosen/pengaturan/keamanan-pin`).
  > **Catatan Langkah 7.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 7.2 — Uji Bypass Step 2 Tanpa Draft Aktif (`new=1` & Akses URL Langsung)**
  - **Window & Akun:** Window A1 — `mahasiswa@politeknik.ac.id`
  - **URL:** `/self-sign/create?step=1&new=1` → lalu tembak `http://localhost:8000/self-sign/create?step=2`
  - **Aksi & Ekspektasi:**
    1. Buka `/self-sign/create?step=1&new=1` untuk memastikan sesi `self_sign_draft` direset bersih.
    2. Ketik manual di address bar: `http://localhost:8000/self-sign/create?step=2`.
    3. Jika Step 2 terbuka tanpa file terunggah, periksa status pratinjau/banner (`Mode Fallback Otomatis` / viewer kosong), lalu klik **Konfirmasi & Tandatangani**, masukkan PIN benar **`123456`**, dan klik **Proses Tanda Tangan**.
    4. **Ekspektasi:** Server **HARUS menolak** penandatanganan tanpa berkas sumber (HTTP 422 — **`Berkas PDF sumber tidak ditemukan. Silakan unggah ulang dokumen Anda.`**) dan **tidak** membuat record dokumen kosong di database/riwayat.
  > **Catatan Langkah 7.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🔍 CASE 8: *Negative Case* — Verifikasi Publik Gagal, PDF Mentah, & Uji *Tampering* (`SHA-256`)

> **Tujuan:** Memastikan `/verification` mampu mendeteksi kode fiktif, PDF yang belum pernah disahkan, dan PDF bertanda tangan yang isinya sudah dimanipulasi meski hanya 1 byte/baris.

- [ ] **Langkah 8.1 — Kode Fiktif & Kode Pengajuan Non-Mandiri yang Salah Format**
  - **Window & Akun:** Window D — Guest / Incognito (Tanpa Login)
  - **URL:** `http://localhost:8000/verification`
  - **Aksi & Ekspektasi:**
    1. Di Tab **Kode verifikasi**, masukkan `MND-2026-9999` (atau `MND-NGASAL-000`) lalu klik **Verifikasi Dokumen**.
    2. **Ekspektasi:** Tampil banner merah **`Dokumen tidak valid atau tidak ditemukan`** dengan pesan *"Kode verifikasi ini tidak terdaftar di database sistem E-Signature PNJ atau isi berkas telah mengalami perubahan."* serta tombol **Coba Lagi**.
    3. Di Tab **Unggah PDF**, klik **Verifikasi Dokumen** tanpa memilih file apapun dan tanpa kode → tampil warning bahwa kode atau berkas wajib diisi; lalu coba unggah file bukan PDF (mis. `.png` jika dipaksa) → ditolak dengan pesan hanya berkas PDF yang dapat diverifikasi.
  > **Catatan Langkah 8.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 8.2 — Upload PDF Mentah vs Upload PDF Bertanda Tangan yang Dimodifikasi (*Tampered*)**
  - **Window & Akun:** Window D — Guest / Incognito (Tanpa Login)
  - **URL:** `http://localhost:8000/verification`
  - **Aksi & Ekspektasi:**
    1. **Upload PDF mentah (belum ditandatangani):** di Tab **Unggah PDF**, unggah `storage/templates/template_bebas_pustaka_mandiri.pdf` (file mentah asli, bukan hasil unduhan Step 3). Klik **Verifikasi Dokumen** → harus ditolak sebagai **`Dokumen tidak valid atau tidak ditemukan`**.
    2. **Upload PDF hasil modifikasi (*Tampered*):** di Tab **Unggah PDF**, unggah `tampered_case1.pdf` (file unduhan Case 1 yang sudah di-*Print-to-PDF* ulang atau diubah sedikit teks/byte-nya, sehingga kode `MND-2026-xxxx` masih terbaca tetapi hash `SHA-256` berubah).
       - *Alternatif jika teks `MND-` ikut berubah saat re-print:* ketik kode `MND-2026-xxxx` di URL `/verification?code=...` atau pilih Tab **Unggah PDF** lalu unggah file `tampered_case1.pdf` dengan memastikan kode `MND-2026-xxxx` terekstrak dari PDF tersebut.
    3. **Ekspektasi:** Saat kode `MND-2026-xxxx` cocok di database tetapi hash `SHA-256` file berbeda dari file asli tersimpan, sistem **HARUS** menampilkan peringatan oranye **`Isi berkas berbeda`** (*"Nomor ini terdaftar, tetapi isi berkas yang Anda unggah tidak sama dengan dokumen yang ditandatangani. Berkas kemungkinan telah diubah."*) dan **TIDAK** menampilkan badge hijau `Berkas selesai diperiksa`.
  > **Catatan Langkah 8.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 🛡️ CASE 9: *Security Case* — Isolasi Lintas-Role & Uji IDOR Unduh/Detail Dokumen

> **Tujuan:** Memastikan tidak ada kebocoran rute antarpengguna (`mahasiswa`, `dosen`, `staff_tu`, `master_admin`) dan dokumen *self-sign* milik satu Mahasiswa tidak dapat dilihat atau diunduh oleh Mahasiswa lain.

- [ ] **Langkah 9.1 — Uji *Cross-Role Guard* (`Mahasiswa` ↔ `Dosen` ↔ `Staff TU` ↔ `Master Admin`)**
  - **Window & Akun:** Window A1 (`mahasiswa@`), Window C1 (`budi.santoso@`), Window B (`stafftu@`), Window E (`admin@`)
  - **Aksi & Ekspektasi:** *(Ketik langsung URL berikut di address bar masing-masing role)*
    1. **Window A1 (`mahasiswa@`)** akses `http://localhost:8000/dosen/tanda-tangan-sendiri` dan `http://localhost:8000/dosen/pengaturan/tanda-tangan` → harus **ditolak/dialihkan** ke dashboard Mahasiswa (`/dashboard`), tidak boleh merender halaman Dosen.
    2. **Window C1 (`budi.santoso@`)** akses `http://localhost:8000/self-sign`, `http://localhost:8000/self-sign/create`, dan `http://localhost:8000/my-documents/self-signed` → harus **ditolak/dialihkan** ke beranda Dosen (`/dosen/beranda`).
    3. **Window B (`stafftu@politeknik.ac.id`)** akses `http://localhost:8000/self-sign` dan `http://localhost:8000/dosen/tanda-tangan-sendiri` → harus **ditolak/dialihkan** (Staff TU tidak memiliki fitur *Self-Sign*).
    4. **Window E (`admin@politeknik.ac.id`)** akses `http://localhost:8000/self-sign` dan `http://localhost:8000/dosen/tanda-tangan-sendiri` → harus **ditolak/dialihkan** ke beranda Admin.
  > **Catatan Langkah 9.1:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

- [ ] **Langkah 9.2 — Uji IDOR Detail & Download Dokumen *Self-Sign* Lintas Mahasiswa**
  - **Window & Akun:** Window A2 — Akun Mahasiswa Baru Case 2 (`ujimandiri.01@politeknik.ac.id`)
  - **URL:** Gunakan `{ID}` dokumen *self-sign* milik `mahasiswa@politeknik.ac.id` yang dicatat pada **Langkah 1.5**
  - **Aksi & Ekspektasi:**
    1. Di **Window A2** (sedang login sebagai `ujimandiri.01@`), tembak langsung di address bar:
       - `http://localhost:8000/my-documents/{ID}`
       - `http://localhost:8000/my-documents/{ID}/download`
       - `http://localhost:8000/documents/download/{ID}`
    2. **Ekspektasi:** Ketiga URL tersebut **HARUS ditolak** (flash error `Dokumen tidak ditemukan...` / HTTP 403 / redirect kembali) — Mahasiswa A2 sama sekali tidak bisa melihat metadata ataupun mengunduh file PDF *self-sign* milik Mahasiswa A1 (`mahasiswa@`).
  > **Catatan Langkah 9.2:** `[ ] Sesuai` / `[ ] Tidak Sesuai` — `...`

---

## 📊 Scorecard per Case

- **Case 1 (Mahasiswa Happy Path & Verifikasi):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 2 (Unconfigured → Setup TTD & PIN):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 3 (Dosen Self-Sign & Riwayat):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 4 (Pagination >4 & Filter Arsip):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 5 (Pengaturan Ubah TTD & PIN):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 6 (Negative Upload & Marker PDF):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 7 (Negative Modal PIN & Bypass Step):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 8 (Negative Verifikasi & Tampering):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`
- **Case 9 (Cross-Role Guard & IDOR Download):** `[ ] Lulus` / `[ ] Ada Kendala` — *Catatan:* `...`

---

## 🏁 Rekap Akhir Modul 4

- **Status Keseluruhan Modul 4:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Ringkasan yang Sesuai:**
  - ...
- **Daftar Temuan / Bug untuk Diperbaiki (copy dari catatan langkah di atas):**
  1. `[Langkah X.Y - URL]` ...
  2. `[Langkah X.Y - URL]` ...
