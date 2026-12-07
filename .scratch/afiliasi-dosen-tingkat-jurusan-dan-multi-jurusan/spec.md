# Spec: Afiliasi Dosen Tingkat Jurusan, Pemisahan Jabatan Struktural, dan Multi-Jurusan

Status: done

## Problem Statement

Dalam pengelolaan data **Dosen** dan alur persuratan di SIGNET saat ini, terdapat dua ketidaksesuaian struktural yang berdampak lintas modul:

1. **Masih terdapat Dosen pada tingkat Program Studi**:
   - Pada data *seed* dan antarmuka **Master Admin**, banyak **Dosen** (seperti Bambang Warsuta selaku Kaprodi TI, 37 Kaprodi lain, serta beberapa dosen pengajar) memiliki homebase (`lecturers.academic_unit_id`) dan baris **Afiliasi Mengajar** (`lecturer_affiliations`) yang menunjuk ke **Unit Akademik** bertipe `prodi`, bukan `jurusan`.
   - Form Tambah **Dosen** di **Master Admin** secara eksplisit memaksa jabatan `Kaprodi` memilih homebase bertipe `prodi` dan mengizinkan `Dosen Pengajar` memilih `prodi`, sementara daftar **Dosen** per jurusan masih menyediakan dropdown **Filter Program Studi**.
   - Penugasan jabatan struktural (`Kajur`, `Sekretaris Jurusan`, `Kaprodi`) pada modal **Master Admin** hanya menulis ke kolom teks `lecturers.position` dan belum menyinkronkan ke tabel `positions`, sehingga informasi prodi yang dipimpin seorang Kaprodi tercampur dengan homebase dosen.
2. **Dukungan Multi-Jurusan belum utuh di seluruh alur operasional**:
   - Walaupun tabel `lecturer_affiliations` sudah ada, pemilihannya di UI **Master Admin** masih menggunakan `<select multiple>` yang kurang ergonomis.
   - **Pengajuan Langsung ke Dosen** oleh **Mahasiswa** (`DocumentType::getSignersByUnit`) dan penyusun rute pengajuan **Staff TU** (`StaffSubmission::positionsFor`) belum membaca `lecturer_affiliations`, sehingga **Dosen** dengan lebih dari satu jurusan tidak muncul pada jurusan afiliasi tambahannya.
   - **Tiket Permintaan Dosen** (`permintaan_dosen`) belum menyimpan `target_academic_unit_id` dan formulirnya hanya memuat jurusan homebase, sehingga dosen multi-jurusan tidak dapat memilih tujuan jurusan tambahannya dan antrean **Staff TU** berisiko menampilkan satu tiket ganda di lintas jurusan.

## Solution

Menegakkan aturan bahwa seluruh **Dosen** hanya bernaung pada **Unit Akademik** tingkat jurusan, memisahkan kepemimpinan prodi/jurusan ke **Jabatan Struktural** (`positions`), dan melengkapi dukungan multi-jurusan secara menyeluruh (mengacu **ADR-0017** dan **GLOSSARY**):

1. **Invariant Dosen Wajib Tingkat Jurusan (3 Lapis)**:
   - Seluruh `lecturers.academic_unit_id` (homebase utama) dan `lecturer_affiliations.academic_unit_id` wajib merujuk **Unit Akademik** bertipe `jurusan`.
   - Ditegakkan serentak melalui: (a) migrasi data & pembaruan *seed* (memindahkan seluruh dosen ber-unit `prodi` ke jurusan induknya dan membersihkan afiliasi sekunder `prodi`), (b) validasi backend & UI **Master Admin**, serta (c) trigger PostgreSQL pada `lecturers` dan `lecturer_affiliations`.
   - Dropdown **Filter Program Studi** pada halaman Master Admin → Pengguna → Dosen dihapus.
2. **Pemisahan Homebase Jurusan dan Jabatan Struktural (`positions`)**:
   - **Dosen** yang menjabat `Kaprodi` tetap ber-homebase di jurusan induknya, sedangkan prodi yang dipimpin dicatat pada tabel `positions`.
   - Modal Tambah & Ubah **Dosen** di **Master Admin** diseragamkan menggunakan pilihan **Jabatan Struktural** terstruktur (`Dosen Pengajar`, `Ketua Jurusan`, `Sekretaris Jurusan`, `Kaprodi`), menampilkan dropdown kondisional **Program Studi yang Dipimpin** di bawah jurusan homebase saat `Kaprodi` dipilih, dan otomatis menyinkronkan ke tabel `positions`.
   - Resolusi pejabat pada `DocumentWorkflow`, `Submission`, `StaffSubmission`, dan `DosenDashboard` memprioritaskan tabel `positions`.
3. **Dukungan Multi-Jurusan Penuh (1 Homebase Utama + 0..N Afiliasi Tambahan)**:
   - Mempertahankan pola 1 Jurusan Homebase Utama (`is_primary = 1`) + 0..N Jurusan Afiliasi Tambahan (`is_primary = 0`), dengan perbaikan UX menjadi daftar **checkbox** di modal Tambah & Ubah **Dosen** **Master Admin**.
   - **Pengajuan Langsung ke Dosen** (`DocumentType::getSignersByUnit`) dan **Pengajuan Staff TU** (`StaffSubmission::positionsFor`) menyertakan `lecturer_affiliations`.
   - **Tiket Permintaan Dosen** (`permintaan_dosen`) menambahkan kolom `target_academic_unit_id`; formulir **Minta Surat** menampilkan seluruh jurusan afiliasi dosen beserta prodi di bawahnya, dan antrean **Staff TU** memfilter berdasarkan `target_academic_unit_id` (dengan fallback untuk data lama).

## User Stories

### A. Master Admin — Pengelolaan Dosen & Jabatan Struktural
1. As a **Master Admin**, I want every **Dosen** (including Kaprodi such as Bambang Warsuta) to have a Jurusan-level homebase only, so that no lecturer is ever placed at the Program Studi level.
2. As a **Master Admin**, I want the **Filter Program Studi** dropdown removed from the Dosen list page, so that the UI reflects that lecturers belong only to Jurusans.
3. As a **Master Admin**, I want to assign a **Dosen** to more than one Jurusan via a checkbox list of additional Jurusans (automatically excluding the selected Homebase Jurusan), so that cross-department teaching affiliations are easy to manage.
4. As a **Master Admin**, I want both the Add and Edit Dosen modals to use structured **Jabatan Struktural** options (`Dosen Pengajar`, `Ketua Jurusan`, `Sekretaris Jurusan`, `Kaprodi`) with a conditional Prodi selector under the Homebase Jurusan when `Kaprodi` is chosen, and automatically sync the `positions` table, so that structural assignments remain accurate without assigning the lecturer's homebase to a Prodi.

### B. Dosen & Staff TU — Tiket Permintaan Dosen Multi-Jurusan
5. As a multi-jurusan **Dosen**, I want the **Minta Surat** form to list all of my affiliated Jurusans (Homebase + additional Jurusans) and their Prodis in the target TU unit selector, so that I can submit a ticket to whichever department handles my request.
6. As a **Staff TU**, I want **Tiket Permintaan Dosen** queues and metrics to isolate tickets by `target_academic_unit_id`, so that a ticket from a multi-jurusan lecturer appears only in the targeted department's queue and is never handled twice across departments.

### C. Mahasiswa, Staff TU, & Workflow — Multi-Jurusan dan Resolusi Jabatan
7. As a **Mahasiswa**, I want **Pengajuan Langsung ke Dosen** to include lecturers who have a secondary teaching affiliation (`lecturer_affiliations`) in my parent Jurusan, so that I can submit direct requests to cross-department lecturers teaching in my department.
8. As a **Staff TU**, I want **Ajukan Dokumen** and **Pengajuan Massal** route builders to resolve Kaprodi/Kajur/Sekjur from `positions` and include lecturers affiliated via `lecturer_affiliations`, so that official routes keep working seamlessly after all Kaprodi homebases move to Jurusan.
9. As a **Dosen** or system workflow, I want approval step resolution (`DocumentWorkflow`, `Submission`) and dashboard role display (`DosenDashboard`) to prioritize `positions` regardless of `lecturers.academic_unit_id` being Jurusan, so that Kaprodi approvals and signatures always route to the right lecturer.

## Implementation Decisions

- **Skema & Trigger Basis Data**:
  - Tambah `target_academic_unit_id INT NULL` (FK ke `academic_units.id` + index) pada `permintaan_dosen`.
  - Tambah trigger PostgreSQL `fn_enforce_lecturer_jurusan_only()` pada `lecturers` dan `lecturer_affiliations` (`ERRCODE = '23514'`).
  - Sediakan skrip migrasi idempoten [migration_lecturer_jurusan_only.sql](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/database/migration_lecturer_jurusan_only.sql).
  - Perbarui seluruh *seed* (`seeds.sql`, `seeds_master.sql`, `seeds_master_admin.sql`) agar semua dosen ber-homebase `jurusan` dan sertakan contoh dosen multi-jurusan (`Dr. Budi Santoso`: Homebase JTIK + afiliasi JTE).
- **Sinkronisasi Jabatan Struktural**:
  - `User::assertLecturerPositionAvailable()` dan `User::syncLecturerStructuralPosition()` menjadikan `positions` sebagai sumber kebenaran keterisian slot `Kajur`, `Sekretaris Jurusan`, dan `Kaprodi`.
  - `AcademicUnit::getActiveUnitsWithLecturerRoleStatus()` membaca keterisian dari `positions` beserta `kajur_lecturer_id`, `sekjur_lecturer_id`, `kaprodi_lecturer_id`, dan `parent_id`.

## Ticket Breakdown

1. [01-skema-trigger-migrasi-dan-seeder-dosen-tingkat-jurusan.md](issues/01-skema-trigger-migrasi-dan-seeder-dosen-tingkat-jurusan.md) — **done**
2. [02-validasi-backend-dan-sinkronisasi-positions-master-admin.md](issues/02-validasi-backend-dan-sinkronisasi-positions-master-admin.md) — **done**
3. [03-ui-master-admin-pengguna-dosen-dan-multi-jurusan-checkbox.md](issues/03-ui-master-admin-pengguna-dosen-dan-multi-jurusan-checkbox.md) — **done**
4. [04-tiket-permintaan-dosen-multi-jurusan-dan-isolasi-antrean-tu.md](issues/04-tiket-permintaan-dosen-multi-jurusan-dan-isolasi-antrean-tu.md) — **done**
5. [05-dukungan-multi-jurusan-mahasiswa-staff-submission-dan-resolusi-positions.md](issues/05-dukungan-multi-jurusan-mahasiswa-staff-submission-dan-resolusi-positions.md) — **done**
6. [06-migrasi-db-penyesuaian-test-dan-verifikasi-menyeluruh.md](issues/06-migrasi-db-penyesuaian-test-dan-verifikasi-menyeluruh.md) — **done**
