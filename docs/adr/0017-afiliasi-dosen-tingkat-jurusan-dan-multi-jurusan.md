---
status: accepted
---

# Afiliasi Dosen Tingkat Jurusan, Pemisahan Jabatan Struktural, dan Multi-Jurusan

Menetapkan bahwa seluruh **Dosen** hanya bernaung pada **Unit Akademik** tingkat jurusan (tidak ada dosen level program studi), mendukung kepemilikan lebih dari satu jurusan melalui pola 1 homebase utama + 0..N **Afiliasi Mengajar** tambahan, serta memisahkan kepemimpinan program studi ke entitas **Jabatan Struktural** (`positions`), menyempurnakan [ADR-0010](0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md) dan [ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md).

## Context

Pada implementasi sebelumnya, profil **Dosen** (`lecturers.academic_unit_id`) mengizinkan penempatan di tingkat program studi — terutama bagi **Dosen** yang menjabat sebagai Kaprodi (seperti Kaprodi TI yang tercatat langsung di unit Prodi TI) dan beberapa dosen pengajar, serta `lecturer_affiliations` masih memiliki data seed sekunder bertipe `prodi`. Akibatnya, daftar dosen terpecah antara level jurusan dan prodi, padahal secara struktural institusi setiap dosen berada di bawah naungan jurusan dan dapat mengajar lintas beberapa jurusan.

Selain itu, walaupun tabel `lecturer_affiliations` sudah tersedia, fitur multi-jurusan belum lengkap di beberapa alur operasional: **Pengajuan Langsung ke Dosen** oleh mahasiswa (`DocumentType::getSignersByUnit`) dan pemilihan pejabat/dosen pada pengajuan **Staff TU** (`StaffSubmission::positionsFor`) belum membaca `lecturer_affiliations`, sedangkan **Tiket Permintaan Dosen** (`permintaan_dosen`) belum menyimpan unit tujuan sehingga tiket dosen multi-jurusan berisiko muncul ganda di antrean Staff TU lintas jurusan.

## Decision

1. **Invariant Dosen Wajib Tingkat Jurusan (3 Lapis)**:
   - `lecturers.academic_unit_id` (homebase utama) dan seluruh baris `lecturer_affiliations.academic_unit_id` wajib merujuk ke **Unit Akademik** bertipe `jurusan`.
   - Invariant ini ditegakkan serentak di tiga lapis: migrasi data/seed (memindahkan seluruh dosen ber-unit prodi ke jurusan induknya), validasi backend & antarmuka **Master Admin**, serta trigger database PostgreSQL pada tabel `lecturers` dan `lecturer_affiliations`.
   - Dropdown filter Program Studi pada halaman daftar **Dosen** di **Master Admin** dihapus.
2. **Pemisahan Homebase Jurusan dari Jabatan Struktural (`positions`)**:
   - **Dosen** yang menjabat sebagai Kaprodi tetap memiliki homebase (`lecturers.academic_unit_id`) di jurusan induknya, sedangkan relasi kepemimpinan pada program studi tertentu dicatat secara eksklusif di tabel `positions` (`academic_unit_id = prodi_id`).
   - Modal Tambah & Ubah **Dosen** di **Master Admin** memakai pilihan **Jabatan Struktural** terstruktur (`Ketua Jurusan`, `Sekretaris Jurusan`, `Kaprodi`, `Dosen Pengajar`), menampilkan pilihan program studi kondisional di bawah jurusan homebase saat jabatan `Kaprodi` dipilih, dan menyinkronkan tabel `positions` secara otomatis.
   - Resolusi pejabat persetujuan pada `DocumentWorkflow`, `Submission`, `StaffSubmission`, dan `DosenDashboard` memprioritaskan tabel `positions` sebelum fallback teks `lecturers.position`.
3. **Dukungan Multi-Jurusan Penuh**:
   - Mempertahankan pola **1 Jurusan Homebase Utama** (`is_primary = 1`) + **0..N Jurusan Afiliasi Tambahan** (`is_primary = 0`) dengan antarmuka checkbox di **Master Admin**.
   - `DocumentType::getSignersByUnit()` dan `StaffSubmission::positionsFor()` menyertakan `lecturer_affiliations` sehingga dosen multi-jurusan dapat dipilih pada seluruh jurusan afiliasinya.
   - Tabel `permintaan_dosen` menambahkan kolom `target_academic_unit_id` (FK ke `academic_units.id`); formulir **Tiket Permintaan Dosen** menampilkan seluruh jurusan afiliasi dosen beserta prodi di bawahnya, dan antrean **Staff TU** memfilter berdasarkan `target_academic_unit_id` (dengan fallback ke homebase dosen untuk data lama) agar tidak terjadi penanganan ganda lintas jurusan.

## Consequences

- **Positif**:
  - Menghilangkan anomali dosen level program studi secara permanen hingga level basis data.
  - Sumber kebenaran penugasan Kaprodi/Kajur/Sekjur terpusat di tabel `positions`, terpisah rapi dari homebase jurusan dosen.
  - Dosen yang mengajar di lebih dari satu jurusan terintegrasi penuh di **Master Admin**, **Pengajuan Langsung ke Dosen**, **Pengajuan Staff TU**, dan **Tiket Permintaan Dosen** tanpa kebocoran antrean antar-jurusan.
- **Konsekuensi / Mitigasi**:
  - Data seed, skrip migrasi, dan pengujian otomatis yang sebelumnya menempatkan `lecturers.academic_unit_id` pada unit bertipe `prodi` harus diperbarui ke jurusan induknya.
  - Catatan pada [ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md) mengenai dosen "ber-homebase di prodi" digantikan oleh keputusan ini; cakupan lintas prodi dalam satu jurusan tetap berlaku karena seluruh dosen kini ber-homebase di jurusan.
