# 🧪 SIGNET — Playbook & Tracker End-to-End Testing (Berbasis Alur Lintas-Role)

Dokumen ini dirancang supaya Anda tidak bingung menghadapi banyaknya role (`Mahasiswa`, `Staff TU Prodi`, `Staff TU Jurusan`, `Dosen Biasa`, `Kaprodi/Verifikator`, `Kajur/Penandatangan`, dan `Master Admin`).

Alih-alih mengetes role satu per satu secara terpisah, kita menggunakan metode **"Chain-First + Scorecard per Modul"**:
1. **Uji per Rantai Alur Bisnis (6 Modul)** — Setiap modul mengikuti perjalanan dokumen dari hulu ke hilir melintasi role terkait, sehingga efek aksi di Role A langsung terlihat dan terverifikasi di Role B.
2. **Satu Modul Selesai → Langsung Catat Scorecard** — Di bagian akhir setiap modul ada tabel **Sesuai / Tidak Sesuai** untuk mencatat temuan secara terstruktur sebelum lanjut ke modul berikutnya.

---

## ⚙️ Tahap 0: Persiapan Cepat (Sekali di Awal)

### 1. Jalankan Server & Pastikan Database Aktif
- Database aktif di [config/database.php](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/config/database.php): **`signet_db`**
- Jalankan server lokal dari root project:
  ```bash
  php -S localhost:8000 -t public
  ```
- *(Opsional — Pre-flight Check via CLI sebelum klik manual)*:
  ```bash
  php bin/smoke-test.php
  php bin/run-all-unit-tests.php
  ```

### 2. Trik Anti-Ribet: Buka Multi-Window Browser Sekaligus
Agar tidak bolak-balik Login & Logout saat mengetes alur estafet antar-role, gunakan **4 profil/window terpisah** (misal: Chrome Normal, Chrome Incognito, Chrome Guest/Profil ke-2, Edge):
- **Window A**: `Mahasiswa`
- **Window B**: `Staff TU` (Prodi / Jurusan)
- **Window C**: `Dosen` (Verifikator / Penandatangan / Pemohon)
- **Window D**: `Master Admin` / Pengunjung Publik (`/verification`)

### 3. Referensi Akun Uji Terverifikasi (`signet_db`)
- **Password semua akun aktif**: `password123`
- **PIN TTD / ACC (6 digit)**: `123456`

| Peran Testing | Nama / Unit | Email Login | NIM / NIP | Catatan Penting |
| :--- | :--- | :--- | :--- | :--- |
| **Master Admin** | Aulia Rahma | `admin@politeknik.ac.id` | `198001012005011001` | Kelola Jurusan, Prodi, Pengguna, Log Audit |
| **Staff TU Jurusan (JTIK)** | Agus Setiawan (JTIK) | `agus.setiawan@politeknik.ac.id` | `198802022014011002` | Kelola **Jenis Dokumen** & periksa dokumen `review_scope = jurusan` (`SP-MAGANG`, `SK-AKTIF`, `REC-LOMBA`) |
| **Staff TU Prodi (TI)** | Admin Prodi TI | `stafftu@politeknik.ac.id` | `198501012010121001` | Periksa dokumen `review_scope = prodi` (`ACC-MBKM`), kelola Template Surat, Permintaan Dosen, Arsip, Pengajuan Massal |
| **Staff TU Nonaktif** | Fajar Nugroho (TMD) | `fajar.nugroho@politeknik.ac.id` | `199404042020011004` | Uji penolakan login akun nonaktif (`is_active = 0`) |
| **Dosen (Kaprodi TI)** | Bambang Warsuta | `verifikator@politeknik.ac.id` | `197300781002045008` | Jabatan `Kaprodi` unit `TI` (cocok uji alur `ACC-MBKM` yang baru diteruskan Staff TU) |
| **Dosen (Kajur JTIK)** | Dr. Hata Maulana | `dosen@politeknik.ac.id` | `197905042006041002` | Jabatan `Kajur` unit `JTIK` (banyak antrean ACC, TTD, & Dari Mahasiswa siap uji) |
| **Dosen Biasa (JTIK)** | Dr. Budi Santoso | `budi.santoso@politeknik.ac.id` | — | Tanpa jabatan Kaprodi/Kajur; punya 4 dokumen di **Dari Mahasiswa** (`TEST-DSN-5029..5031, 5043`) |
| **Dosen Pemohon** | Dr. Rina Kartika | `rina.kartika@politeknik.ac.id` | — | Untuk uji **Minta Surat** ke Staff TU |
| **Mahasiswa Utama (TI)** | Danar Mahasiswa | `mahasiswa@politeknik.ac.id` | `4332301001` | Pengajuan baru, Self-Sign, Pengaturan TTD/PIN |
| **Mahasiswa Uji Revisi/Draf** | Rizki Pratama (TI) | `demo3@politeknik.ac.id` | `4332301103` | Punya dokumen `TEST-PGJ-5036` (Perlu Revisi) & `TEST-PGJ-5038` (Draf) |
| **Mahasiswa Uji Selesai/Ditolak** | Ahmad Fauzi (TI) | `demo1@politeknik.ac.id` | `4332301101` | Punya `TEST-PGJ-5034` (`signed`, No: `PNJ/TI/2026/0143`) & `TEST-PGJ-5037` (`rejected`) |
| **Lintas Jurusan (Mesin)** | Staff TU JTM / Mhs D3-TM | `tu.jtm@politeknik.ac.id` / `mhs.d3-tm.1@politeknik.ac.id` | `202420101` (Mhs) | Untuk uji isolasi antarjurusan di Modul 6 |

> [!TIP]
> **Aturan Scoping Staff TU (Penting!)**:
> Berdasarkan [Document.php](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/app/Models/Document.php#L727-L765), antrean **Staff TU Prodi (`stafftu@`)** hanya menampilkan dokumen bertipe `review_scope = prodi` (contoh: **Surat Persetujuan MBKM / `ACC-MBKM`**), sedangkan dokumen bertipe `review_scope = jurusan` (**`SP-MAGANG`**, **`SK-AKTIF`**, **`REC-LOMBA`**) masuk ke antrean **Admin Jurusan (`agus.setiawan@`)**. Dan menu **Jenis Dokumen** hanya muncul untuk **Admin Jurusan**.

---

## 📊 Ringkasan Progress Keseluruhan

| Modul | Fokus Alur Utama | Role Terlibat | Status |
| :--- | :--- | :--- | :---: |
| **Modul 1** | Auth, Pengaturan TTD/PIN & Master Data | Guest, Master Admin, Admin Jurusan, Mahasiswa, Dosen | ⬜ Belum |
| **Modul 2** | Alur Inti Pengajuan Pejabat + Revisi + Arsip + Verifikasi Publik | Mahasiswa → Staff TU → Kaprodi/Kajur → Publik | ⬜ Belum |
| **Modul 3** | Pengajuan Langsung ke Dosen (`langsung_dosen`) | Mahasiswa → Dosen → Staff TU (jika dialihkan) | ⬜ Belum |
| **Modul 4** | Tanda Tangan Mandiri (Self-Sign) & Verifikasi QR | Mahasiswa, Dosen → Publik | ⬜ Belum |
| **Modul 5** | Permintaan Surat Dinas Dosen & Layanan Pengajuan Staff TU | Dosen ↔ Staff TU | ⬜ Belum |
| **Modul 6** | Isolasi Multi-Jurusan & Keamanan Hak Akses | Lintas Jurusan (JTIK vs JTM) & Cross-Role | ⬜ Belum |

---

## 🧱 MODUL 1: Fondasi — Auth, Pengaturan Kredensial (TTD & PIN), & Master Data

**Tujuan:** Memastikan seluruh gerbang login, pengaturan spesimen tanda tangan/PIN, dan master data kelembagaan/jenis dokumen berfungsi sebelum transaksi dokumen dijalankan.

### Akun yang Dipakai
- Guest (belum login), `fajar.nugroho@politeknik.ac.id` (nonaktif), `admin@politeknik.ac.id`, `agus.setiawan@politeknik.ac.id`, `mahasiswa@politeknik.ac.id`, `verifikator@politeknik.ac.id`.

### Checklist Fitur Utama
- [x] **Auth & Register (`/login`, `/register`, `/logout`)**
  - Login dengan **Email** dan dengan **NIM/NIP** berhasil mengarahkan ke dashboard sesuai role masing-masing.
  - Login dengan akun nonaktif (`fajar.nugroho@politeknik.ac.id`) ditolak dengan pesan error yang jelas.
  - Daftar akun mahasiswa baru di `/register` (uji validasi field wajib & NIM/email unik), lalu coba login dengan akun baru tersebut.
- [ ] **Master Admin (`/admin/beranda`, `/admin/jurusan-prodi`, `/admin/program-studi`, `/admin/pengguna/*`, `/admin/log-audit`)**
  - Beranda menampilkan angka statistik jurusan, prodi, pengguna aktif/nonaktif, dokumen bulan ini, dan aktivitas terbaru secara dinamis.
  - Tambah / edit Jurusan di `/admin/jurusan-prodi` dan Program Studi di `/admin/program-studi`.
  - Buka `/admin/pengguna/mahasiswa`, `/admin/pengguna/dosen`, `/admin/pengguna/staff`: cek drill-down jurusan/prodi, filter/pencarian, tambah pengguna baru, reset password, dan toggle status aktif/nonaktif.
  - Buka `/admin/log-audit`: pastikan aksi perubahan data oleh Master Admin tercatat.
- [ ] **Master Jenis Dokumen & Template (`agus.setiawan@politeknik.ac.id` & `stafftu@politeknik.ac.id`)**
  - Login sebagai **Admin Jurusan JTIK (`agus.setiawan@`)**: buka `/staff/document-types`, pastikan menu terlihat dan daftar jenis dokumen muncul. Uji buka form `/staff/document-types/create` dan `/staff/document-types/{id}/edit` (rute persetujuan default & `review_scope`).
  - Login sebagai **Admin Prodi TI (`stafftu@`)**: pastikan menu *Jenis Dokumen* **tidak muncul** di sidebar dan akses langsung ke `/staff/document-types` ditolak.
  - Di `/staff/templates`: uji unggah versi template baru / lihat riwayat versi (`/staff/templates/{id}/versions`) dan aktivasi versi.
- [ ] **Pengaturan TTD & PIN (`Mahasiswa`: `/settings/signature`, `/settings/pin` & `Dosen`: `/dosen/pengaturan/tanda-tangan`, `/dosen/pengaturan/keamanan-pin`)**
  - Uji simpan/ganti spesimen tanda tangan (Canvas atau Upload PNG/JPG) dan verifikasi preview tampil.
  - Uji ubah PIN 6 digit (validasi panjang/angka harus 6 digit).

### 📝 Scorecard Modul 1
- **Status Modul:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Yang Sesuai:**
  - ...
- **Yang Tidak Sesuai / Bug / UI Aneh:**
  - Buat text "Menampilkan 5 dari 5 dokumen" menjadi dinamis jika hardcoded di halaman (http://localhost:8000/staff/document-types)
  - Kenapa surat magang ada 5 data di halaman (http://localhost:8000/staff/document-types)
  - buat apa ada UI yang punya text "Lainnya System Default Jenis bawaan sistem. Selalu langsung ke dosen dan tidak dapat diubah. TERKUNCI"? di halaman (http://localhost:8000/staff/document-types)
  - apa bedanya tombol "+ tambah penandatangan" dan "+ tambah langkah" di halaman (http://localhost:8000/staff/document-types)
  - peringatan teks "Penanda tidak cocok: {{ttd_kajur}} ada di template tetapi tidak ada langkah Tanda Tangan untuk Kajur." langsung hilang saat tekan tombol "+ tambah penandatangan" dan "+ tambah langkah". Padahal, dokumen belum diupload. Seharusnya sistem check dulu. di halaman (http://localhost:8000/staff/document-types)

---

## 🔄 MODUL 2: Alur Inti Surat Resmi Pejabat (Estafet Hulu ke Hilir)

**Tujuan:** Menguji jantung aplikasi SIGNET: pengajuan mahasiswa melalui template resmi → pemeriksaan awal Staff TU → verifikasi berjenjang (ACC) → tanda tangan digital pejabat → penerbitan nomor surat resmi atomik → arsip & verifikasi publik (termasuk siklus Revisi & Penolakan).

### Jalur Uji yang Direkomendasikan (2 Jalur Pelengkap)
- **Jalur 2A — Baru dari Awal (`scope=prodi`, pakai `ACC-MBKM`)**:
  `mahasiswa@politeknik.ac.id` → `stafftu@politeknik.ac.id` → `verifikator@politeknik.ac.id` (Kaprodi) → `dosen@politeknik.ac.id` (Kajur) → `/verification`
- **Jalur 2B — Data Siap Uji (`scope=jurusan`, pakai seed JTIK)**:
  `agus.setiawan@politeknik.ac.id` (proses `TEST-PGJ-5032` / `TEST-PGJ-5033`) → `dosen@politeknik.ac.id` (Kajur punya antrean **ACC** `TEST-PGJ-5016..5024` & **Tanda Tangan** `TEST-PGJ-5001..5015`) → `demo3@politeknik.ac.id` (uji upload revisi `TEST-PGJ-5036`).

### Checklist Fitur Utama
- [ ] **1. Katalog Template & Ajukan Dokumen (`Mahasiswa`)**
  - Buka `/templates`: cari/filter template, klik detail (`/templates/{id}`), cek pratinjau kanvas PDF, aturan pengeditan, stepper alur persetujuan, dan tombol **Unduh Template**.
  - Buka `/submissions/create`: pilih **Surat Persetujuan MBKM (`ACC-MBKM`)** (Jalur 2A), perhatikan pratinjau alur & penanda wajib (`{{...}}`).
  - Unggah PDF template valid (mis. `storage/templates/template_persetujuan_mbkm_jtik.pdf` atau template yang baru diunduh): cek validasi penanda PDF berjalan, lalu submit pengajuan.
  - Pastikan dokumen muncul di `/my-documents/in-progress` dengan kode `PGJ-2026-xxxx` dan status awal `checking_staff` (Menunggu Pemeriksaan Staff TU).
- [ ] **2. Pemeriksaan Awal Staff TU (`/staff/dashboard`, `/staff/queue/needs-review`, `/staff/queue/detail/{id}`)**
  - Login `stafftu@politeknik.ac.id` (untuk `ACC-MBKM` Jalur 2A) dan `agus.setiawan@politeknik.ac.id` (untuk `TEST-PGJ-5032` / `TEST-PGJ-5033` Jalur 2B).
  - Cek angka stat cards di `/staff/dashboard` & tabel *Terlama Menunggu Pemeriksaan* bertambah/sesuai DB.
  - Buka detail dokumen: cek preview PDF di iframe, cek **Kriteria Kelayakan Berkas Awal**.
  - Uji aksi **Ubah Rute** (modal ubah alur persetujuan) dan **Teruskan** ke pejabat verifikator/penandatangan.
  - *(Cabang Revisi/Tolak)*: Pada salah satu dokumen uji lain (misal `PGJ-2026-0142` di `agus.setiawan@`), uji aksi **Minta Revisi / Tolak** dengan catatan alasan → cek pindah ke tab `/staff/queue/rejected`.
- [ ] **3. Siklus Revisi oleh Mahasiswa (`demo3@politeknik.ac.id` / `Mahasiswa`)**
  - Login `demo3@politeknik.ac.id`, buka `/my-documents/revision`, temukan `TEST-PGJ-5036` (dan dokumen yang baru dikembalikan pada langkah 2).
  - Buka detail (`/my-documents/{id}`), cek catatan penolakan/revisi tampil jelas, lalu **Unggah Berkas Revisi (v2)**.
  - Pastikan status dokumen kembali aktif ke antrean proses & versi berkas bertambah menjadi `v2`.
- [ ] **4. Verifikasi Pejabat / ACC (`Dosen` → `/dosen/perlu-tindakan/acc`)**
  - Login `verifikator@politeknik.ac.id` (untuk `ACC-MBKM` yang diteruskan di Jalur 2A) dan/atau `dosen@politeknik.ac.id` (`TEST-PGJ-5016..5024`).
  - Buka `/dosen/perlu-tindakan/acc`: cek filter jabatan, buka detail `/dosen/perlu-tindakan/acc/{id}`, cek zoom preview PDF (`75%-150%`).
  - Klik **Setujui (ACC)** dengan PIN `123456` (uji juga input PIN salah → harus gagal tanpa merusak status!).
  - Uji **ACC Massal** pada beberapa dokumen sekaligus (misal `TEST-PGJ-5016` & `5017` di akun `dosen@`).
  - Pastikan dokumen berpindah ke tahap **Menunggu Tanda Tangan** (`waiting_signature`).
- [ ] **5. Pengesahan Tanda Tangan Digital (`Dosen` → `/dosen/perlu-tindakan/tanda-tangan`)**
  - Login `dosen@politeknik.ac.id` (Kajur JTIK), buka `/dosen/perlu-tindakan/tanda-tangan`.
  - Cek pagination `> 4` baris (*Tampilkan lainnya*) & badge *Mendesak*, lalu uji **Tanda Tangani** tunggal pada 1 dokumen (PIN `123456`) dan **TTD Massal** pada 2 dokumen (`TEST-PGJ-5001`, `5002`).
  - Cek pratinjau TTD sebelum tanda tangan, lalu setelah ditandatangani pastikan status berubah menjadi `signed` dan **Nomor Surat Resmi** terbit otomatis (tidak duplikat/kosong).
- [ ] **6. Selesai, Unduh PDF, Riwayat, Buku Besar Arsip, & Verifikasi Publik**
  - Login kembali sebagai `Mahasiswa` (`/my-documents/completed`): dokumen berstatus Selesai, Nomor Surat Resmi tampil, tombol **Unduh** mengunduh PDF yang sudah ter-stamp TTD/QR.
  - Cek di `Dosen` (`/dosen/riwayat`): dokumen yang baru ditandatangani/di-ACC muncul dengan filter default, tombol *Unduh* aktif untuk yang sudah sah & *Cek Verifikasi* mengarah ke kode yang benar.
  - Cek di `Staff TU` (`/staff/archive`): dokumen muncul di Buku Besar Arsip (cek tab `Semua`, `Menunggu TTD`, `Selesai`, `Dibatalkan` dan drawer detail di kanan).
  - Buka `/verification` (tanpa login / incognito): cek keaslian dengan **Kode Pengajuan** / **Nomor Surat** (misal `PNJ/TI/2026/0143` atau nomor surat baru) → status harus **Valid / Sah** beserta jejak approval; uji juga kode palsu `DOC-PALSU-999` → harus **Tidak Ditemukan**.
  - Cek ikon lonceng **Notifikasi Topbar** di akun Mahasiswa/Staff/Dosen menerima notifikasi alur.

### 📝 Scorecard Modul 2
- **Status Modul:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Yang Sesuai:**
  - ...
- **Yang Tidak Sesuai / Bug / UI Aneh:**
  - hilangkan teks "Baru diperbarui" di halaman http://localhost:8000/templates
  - UI untuk data template dokumen Surat Bebas Perpustakaan Mandiri aneh, kenapa alur pengesahan kaprodi -> kajur padahal ini surat untuk tandan tangan sendiri. di halaman detail template juga, preview dokumen tidak sama seperti file yang didownload, Samakan itu, preview dokumen juga seharusnya menunjukkan file sebenarnya dari file yang didownload, bukan ada tambahan UI atau css semacam itu, pakai iframe saja. Hapus teks "Dilengkapi penanda otomatis" di halaman detail. Hapus teks "
Unduh Berkas Mentah" karena pemborosan.
  - preview dokumen di halaman detail template dokumen tidak sesuai file asli. 
  - Buat component Aturan Pengeditan dan Alur Dokumen
 informasinya benar-benar sesuai database bukan hardcode. untuk halaman detail template dokumen. kasusnya ini data http://localhost:8000/templates/10 Surat Bebas Perpustakaan Mandiri
 - buat feature yang benar-benar check dokumen yang diupload itu 


---

## 🎓 MODUL 3: Alur Pengajuan Langsung ke Dosen (`langsung_dosen`)

**Tujuan:** Memastikan pengajuan mahasiswa yang ditujukan langsung ke dosen (bimbingan TA, logbook, atau jenis `Lainnya`) terpisah dari antrean TTD/ACC resmi pejabat, dan mendukung aksi Tinjau, Tanda Tangani, Tolak, serta Alihkan ke TU.

### Akun & Data Uji
- `mahasiswa@politeknik.ac.id` (pengajuan baru)
- `dosen@politeknik.ac.id` (`TEST-DSN-5025, 5026, 5039, 5040`)
- `budi.santoso@politeknik.ac.id` (`TEST-DSN-5029, 5030, 5031, 5043` — Dosen Biasa)
- `agus.setiawan@politeknik.ac.id` / `stafftu@politeknik.ac.id` (penerima alihan ke TU)

### Checklist Fitur Utama
- [ ] **Ajukan Langsung ke Dosen (`/submissions/create`)**
  - Login `mahasiswa@politeknik.ac.id`, pilih jenis **Persetujuan Pembimbing Tugas Akhir (`ACC-TA`)** atau **Lainnya**.
  - Cek dropdown **Dosen Tujuan** hanya berisi dosen dalam unit/jurusan mahasiswa (tidak bercampur jurusan lain).
  - Pilih tujuan `Dr. Budi Santoso, M.T.` (atau `Dr. Hata Maulana`), unggah PDF, dan kirim.
  - Pastikan muncul di `/my-documents/in-progress`.
- [ ] **Antrean `Dari Mahasiswa` pada Akun Dosen (`/dosen/perlu-tindakan/dari-mahasiswa`)**
  - Login `budi.santoso@politeknik.ac.id` (Dosen Biasa) & `dosen@politeknik.ac.id` (Kajur): pastikan dokumen hanya muncul di **Perlu Tindakan > Dari Mahasiswa** (tidak bocor ke tab Tanda Tangan / ACC).
  - Uji aksi **Tinjau Detail** (`/dosen/perlu-tindakan/dari-mahasiswa/{id}`): cek PDF & zoom preview.
  - Uji aksi **Tanda Tangani** (misal `TEST-DSN-5030` di Budi atau `TEST-DSN-5039` di Hata) dengan PIN `123456` → cek dokumen selesai di akun mahasiswa (`demo2@` / `demo3@`) dan di `/dosen/riwayat`.
  - Uji aksi **Tolak** (misal `TEST-DSN-5043` di Budi) dengan alasan penolakan (cek validasi form saat submit kosong lalu isi alasan) → cek mahasiswa melihat status revisi/tolak.
  - Uji aksi **Alihkan ke TU** (misal `TEST-DSN-5026` di Hata atau `TEST-DSN-5031` di Budi) → pastikan dokumen hilang dari antrean dosen dan masuk ke proses **Staff TU**.

### 📝 Scorecard Modul 3
- **Status Modul:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Yang Sesuai:**
  - ...
- **Yang Tidak Sesuai / Bug / UI Aneh:**
  - ...

---

## ✍️ MODUL 4: Tanda Tangan Mandiri (Self-Sign)

**Tujuan:** Memastikan baik Mahasiswa maupun Dosen dapat menandatangani dokumen PDF secara mandiri tanpa alur verifikasi pihak lain, hasilnya bisa diunduh, dan terverifikasi sebagai tanda tangan mandiri di layanan publik.

### Akun & Data Uji
- `mahasiswa@politeknik.ac.id` (atau `demo2@politeknik.ac.id` yang sudah memiliki `TEST-MND-5035`)
- `dosen@politeknik.ac.id`

### Checklist Fitur Utama
- [ ] **Self-Sign Mahasiswa (`/self-sign` → `/self-sign/create`)**
  - Buka `/self-sign`: pastikan panel kanan menampilkan spesimen tanda tangan asli milik akun dan tanggal pembaruan yang valid.
  - Jalankan wizard **Tanda Tangan Sendiri** (`/self-sign/create`): isi judul/kode, unggah berkas PDF, atur posisi tanda tangan, masukkan PIN `123456`, dan selesaikan penandatanganan.
  - Pastikan dokumen baru tampil di tabel `/self-sign` dan `/my-documents/self-signed`.
  - Klik tombol **Unduh** (file PDF terunduh valid) dan klik **Verifikasi** → menuju `/verification?code=...` dengan status **Tanda Tangan Mandiri Sah**.
- [ ] **Self-Sign Dosen (`/dosen/tanda-tangan-sendiri` → `/dosen/tanda-tangan-sendiri/create`)**
  - Login `dosen@politeknik.ac.id`, buka `/dosen/tanda-tangan-sendiri`, lakukan 1 kali tanda tangan mandiri penuh hingga selesai dan unduh hasilnya.
  - Cek kode pelacakan dokumen hasil self-sign dosen di `/verification`.

### 📝 Scorecard Modul 4
- **Status Modul:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Yang Sesuai:**
  - ...
- **Yang Tidak Sesuai / Bug / UI Aneh:**
  - ...

---

## 📨 MODUL 5: Permintaan Surat Dinas Dosen & Pengajuan Staff TU

**Tujuan:** Menguji alur layanan Staff TU sebagai pembuat/pengelola surat dinas: permintaan surat dari dosen ke TU, pengajuan atas nama pihak lain oleh Staff TU, pengajuan massal (batch), serta penarikan pengajuan dan audit log.

### Akun & Data Uji
- `rina.kartika@politeknik.ac.id` & `verifikator@politeknik.ac.id` (Dosen pemohon)
- `stafftu@politeknik.ac.id` (Staff TU Prodi TI)
- `agus.setiawan@politeknik.ac.id` (Staff TU Jurusan JTIK)

### Checklist Fitur Utama
- [ ] **Dosen Minta Surat (`/dosen/minta-surat` → `/dosen/minta-surat/create`)**
  - Login `rina.kartika@politeknik.ac.id`, buat permintaan surat baru lengkap dengan lampiran pendukung (PDF/DOCX/XLSX) dan pilih unit tujuan penanganan.
  - Cek daftar di `/dosen/minta-surat`: cek tab status (`baru`, `diproses`, `menunggu_info`, `selesai`, `dialihkan`), uji tombol **Ajukan Ulang** (`?reapply` pada tiket `dialihkan`, misal di `verifikator@` pada `TEST-PMT-5005`), dan uji tombol **Batalkan** pada tiket baru jika tersedia.
- [ ] **Pemrosesan di Staff TU (`/staff/permintaan-dosen`)**
  - Login `stafftu@politeknik.ac.id`, buka `/staff/permintaan-dosen`, cek tiket baru dari dosen muncul + lampiran bisa diunduh.
  - Uji jalur **Kirim Surat Langsung** (unggah/kirim file final) → cek di sisi Dosen status menjadi `selesai` dan tombol *Unduh Surat Sah* berfungsi (`/dosen/minta-surat/{id}/download`).
  - Uji jalur **Buat Pengajuan Resmi dari Tiket** (`/staff/submissions/create?from_request={id}`) → pastikan form otomatis terisi data & lampiran tiket dosen!
  - Uji aksi **Tolak / Alihkan** pada 1 tiket uji dengan alasan.
- [ ] **Ajukan Dokumen Atas Nama & Pengajuan Saya (`Staff TU`)**
  - Buka `/staff/submissions/create`: uji pencarian pemohon (`/staff/submissions/applicants`) untuk subjek **Mahasiswa**, **Dosen**, dan **Internal Unit**. Submit 1 pengajuan.
  - Buka `/staff/pengajuan-saya/dalam-proses`, `/perlu-revisi`, `/selesai`, `/ditarik`: cek pengajuan yang dibuat sendiri oleh Staff TU muncul di sini (bukan di antrean pemeriksaan staf lain jika sesuai aturan), lalu uji aksi **Tarik Pengajuan** (`/staff/pengajuan/{id}/tarik`) → pastikan berpindah ke tab **Ditarik**.
- [ ] **Pengajuan Massal (`/staff/batch`)**
  - Buka `/staff/batch`: pilih jenis dokumen, unggah beberapa PDF sekaligus (`2-3` file), jalankan validasi & upload massal → cek halaman hasil `/staff/batch/result` menampilkan status per file secara jelas.
- [ ] **Riwayat & Log Aktivitas Staff TU (`/staff/logs`)**
  - Buka `/staff/logs`: cek ke-4 tab (`Aktivitas`, `Log Alur`, `Dokumen Langsung ke Dosen`, `Pengaturan`) beserta filter pelaku & pencarian berfungsi dengan data nyata.

### 📝 Scorecard Modul 5
- **Status Modul:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Yang Sesuai:**
  - ...
- **Yang Tidak Sesuai / Bug / UI Aneh:**
  - ...

---

## 🛡️ MODUL 6: Isolasi Data Multi-Jurusan & Keamanan Akses

**Tujuan:** Memastikan pemisahan data antar 7 Jurusan / 33 Prodi berjalan ketat (tidak bocor antar unit) dan setiap role terblokir dari halaman yang bukan haknya.

### Akun & Data Uji
- `tu.jtm@politeknik.ac.id` (Staff TU Jurusan Teknik Mesin) & `tu.d3-tm@politeknik.ac.id` (Staff TU Prodi D3-TM)
- `mhs.d3-tm.1@politeknik.ac.id` (Mahasiswa D3-TM, NIM `202420101`)
- `kaprodi.d3-tm@politeknik.ac.id` (Kaprodi D3-TM, punya `PGJ-2026-0302` di ACC)
- `kajur.jtm@politeknik.ac.id` (Kajur Teknik Mesin)
- `mahasiswa@politeknik.ac.id` & `stafftu@politeknik.ac.id` (untuk uji akses lintas-role)

### Checklist Fitur Utama
- [ ] **Isolasi Antrean Staff TU Lintas Jurusan**
  - Login `tu.jtm@politeknik.ac.id` → buka `/staff/queue/needs-review`.
  - **Ekspektasi:** Dokumen Teknik Mesin (`PGJ-2026-0301`) tampil, sedangkan dokumen JTIK (`PGJ-2026-0142`, `TEST-PGJ-5032`) **tidak boleh muncul** dan akses langsung ke URL `/staff/queue/detail/1` harus ditolak!
- [ ] **Isolasi Pilihan Dosen & Template Mahasiswa Lintas Jurusan**
  - Login `mhs.d3-tm.1@politeknik.ac.id` → buka `/submissions/create` dan pilih `ACC-TA` / `Lainnya`.
  - **Ekspektasi:** Dropdown Dosen Tujuan hanya menampilkan dosen di lingkungan **Teknik Mesin** (misal Prof. Bambang Sugiarto / Ir. Gatot Subroto), bukan dosen JTIK.
- [ ] **Alur Dosen Lintas Jurusan (`kaprodi.d3-tm@` & `kajur.jtm@`)**
  - Login `kaprodi.d3-tm@politeknik.ac.id` → buka `/dosen/perlu-tindakan/acc`, ACC `PGJ-2026-0302` dengan PIN `123456`.
  - Login `kajur.jtm@politeknik.ac.id` → pastikan dokumen yang diteruskan muncul di antrean TTD Kajur JTM.
- [ ] **Keamanan Route Guard Lintas-Role**
  - Saat login sebagai `Mahasiswa`, coba akses langsung `/staff/dashboard`, `/dosen/beranda`, `/admin/beranda` → harus dialihkan / ditolak (`403` atau redirect ke `/dashboard`).
  - Saat login sebagai `Staff TU Prodi` (`stafftu@`), coba akses `/staff/document-types` atau `/admin/beranda` → harus ditolak.
  - Saat login sebagai `Dosen`, coba akses `/submissions/create` (milik mahasiswa) atau `/admin/pengguna/mahasiswa` → harus ditolak.

### 📝 Scorecard Modul 6
- **Status Modul:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Yang Sesuai:**
  - ...
- **Yang Tidak Sesuai / Bug / UI Aneh:**
  - ...

---

## 📋 Format Cepat Lapor Hasil per Modul di Chat

Setiap selesai mengetes **1 modul**, cukup kirim laporan singkat dengan format ini di chat supaya langsung kita catat atau perbaiki jika ada bug:

```text
Modul: [Nama/Nomor Modul, misal Modul 2]
Status: [Lulus / Ada Kendala]
Sesuai:
- ...
Tidak Sesuai:
- [URL/Halaman] Masalah yang terjadi (ekspektasi vs kenyataan)
```
