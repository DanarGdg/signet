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
| **Staff TU Jurusan (JTIK)** | Agus Setiawan (JTIK) | `agus.setiawan@politeknik.ac.id` | `198802022014011002` | Kelola **Jenis Dokumen** & periksa dokumen `review_scope = jurusan` (`SK-AKTIF`, `REC-LOMBA`) |
| **Staff TU Prodi (TI)** | Admin Prodi TI | `stafftu@politeknik.ac.id` | `198501012010121001` | Periksa dokumen `review_scope = prodi` (`SP-MAGANG-TI`, `ACC-MBKM`), kelola Template Surat, Permintaan Dosen, Arsip, Pengajuan Massal |
| **Staff TU Nonaktif** | Fajar Nugroho (TMD) | `fajar.nugroho@politeknik.ac.id` | `199404042020011004` | Uji penolakan login akun nonaktif (`is_active = 0`) |
| **Dosen (Kaprodi TI)** | Bambang Warsuta | `verifikator@politeknik.ac.id` | `197300781002045008` | Jabatan `Kaprodi` unit `TI` (penandatangan/verifikator alur `SP-MAGANG-TI` & `ACC-MBKM`) |
| **Dosen (Kajur JTIK)** | Dr. Hata Maulana | `dosen@politeknik.ac.id` | `197905042006041002` | Jabatan `Kajur` unit `JTIK` (penandatangan akhir JTIK; punya antrean ACC `TEST-PGJ-5016..5024`, TTD `TEST-PGJ-5001..5015`, & Dari Mahasiswa) |
| **Dosen (Sekjur JTIK)** | Ir. Hendra Wijaya | `hendra.wijaya@politeknik.ac.id` | — | Jabatan `Sekretaris Jurusan` unit `JTIK` (bisa dipakai saat uji tambah langkah di fitur **Ubah Alur**) |
| **Dosen Biasa (JTIK)** | Dr. Budi Santoso | `budi.santoso@politeknik.ac.id` | — | Tanpa jabatan Kaprodi/Kajur; punya 4 dokumen di **Dari Mahasiswa** (`TEST-DSN-5029..5031, 5043`) |
| **Dosen Pemohon** | Dr. Rina Kartika | `rina.kartika@politeknik.ac.id` | — | Untuk uji **Minta Surat** ke Staff TU |
| **Mahasiswa Utama (TI)** | Danar Mahasiswa | `mahasiswa@politeknik.ac.id` | `4332301001` | Pengajuan baru, Self-Sign, Pengaturan TTD/PIN |
| **Mahasiswa Uji Revisi/Draf** | Rizki Pratama (TI) | `demo3@politeknik.ac.id` | `4332301103` | Punya dokumen `TEST-PGJ-5036` (Perlu Revisi) & `TEST-PGJ-5038` (Draf) |
| **Mahasiswa Uji Selesai/Ditolak** | Ahmad Fauzi (TI) | `demo1@politeknik.ac.id` | `4332301101` | Punya `TEST-PGJ-5034` (`signed`, No: `PNJ/TI/2026/0143`) & `TEST-PGJ-5037` (`rejected`) |
| **Lintas Jurusan (Mesin)** | Staff TU JTM / Mhs D3-TM | `tu.jtm@politeknik.ac.id` / `mhs.d3-tm.1@politeknik.ac.id` | `202420101` (Mhs) | Untuk uji isolasi antarjurusan di Modul 6 |

> [!TIP]
> **Aturan Scoping Staff TU (Penting!)**:
> Berdasarkan [Document.php](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/app/Models/Document.php#L727-L765), antrean **Staff TU Prodi (`stafftu@`)** hanya menampilkan dokumen bertipe `review_scope = prodi` (contoh: **`SP-MAGANG-TI`**, **`ACC-MBKM`**), sedangkan dokumen bertipe `review_scope = jurusan` (**`SK-AKTIF`**, **`REC-LOMBA`**) masuk ke antrean **Admin Jurusan (`agus.setiawan@`)**. Dan menu **Jenis Dokumen** hanya muncul untuk **Admin Jurusan**.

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
  - ...

---

## 🔄 MODUL 2: Alur Inti Surat Resmi Pejabat (6 Case Terpisah)

> [!IMPORTANT]
> Panduan langkah-demi-langkah berurutan beserta kolom catatan per langkah untuk **Modul 2** sudah dipisahkan ke dokumen khusus:
> 👉 **[modul-2-surat-resmi-runbook.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/.scratch/modul-2-surat-resmi-runbook.md)**

### Ringkasan Progress Case Modul 2
- [ ] **Case 1:** Alur Lancar Jaya Multi-Tahap (`SP-MAGANG-TI`: Mahasiswa → Staff TU Prodi → Kaprodi → Kajur → Arsip & Verifikasi Publik)
- [ ] **Case 2:** Siklus Revisi Staff TU → Unggah Ulang Mahasiswa (`v2`) → Diteruskan Sampai Sah (`SK-AKTIF`, `scope=jurusan`)
- [ ] **Case 3:** Perubahan Alur (`Ubah Alur`) oleh Staff TU + Validasi Negatif & Cek Log Alur (`/staff/logs?tab=alur`)
- [ ] **Case 4:** Uji PIN Salah (`000000`) & Penolakan Permanen oleh Dosen (`Tolak`)
- [ ] **Case 5:** Tanda Tangan Massal Dosen + Filter, Pencarian & Tab Staff TU
- [ ] **Case 6:** Uji Negatif Upload PDF (Tanpa Penanda `{{...}}` / Non-PDF) & `Setujui Massal (ACC)` Dosen

### 📝 Scorecard Ringkas Modul 2
- **Status Modul:** `[ ] Lulus Penuh` / `[ ] Lulus dengan Catatan` / `[ ] Gagal`
- **Catatan Utama:** *(Detail catatan per langkah ada di [modul-2-surat-resmi-runbook.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/.scratch/modul-2-surat-resmi-runbook.md))*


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
