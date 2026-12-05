# Spec: Penyelarasan Cakupan Unit Akademik Staff TU, Perbaikan Alur Pengajuan Massal, dan Pembenahan Buku Besar Arsip

Status: ready-for-agent

## Problem Statement

Pada portal **Staff TU** saat ini, terdapat sejumlah ketidakselarasan batasan **Unit Akademik**, cacat tampilan, serta filter yang belum berfungsi yang mengganggu operasional harian **Staff TU Program Studi** maupun **Staff TU Jurusan**:

1. **Kebocoran Daftar Jenis Dokumen di Antrean Dokumen:**
   - Pada menu **Antrean Dokumen**, dropdown filter **Jenis Dokumen** menampilkan seluruh jenis dokumen aktif dari seluruh program studi dan jurusan, termasuk **Jenis Dokumen** milik program studi lain (seperti *Surat Pengantar Magang — RKS/TKJ/TMD/TMJ* saat login sebagai **Staff TU Program Studi** Teknik Informatika), jenis berlingkup jurusan yang tidak masuk antrean prodi, serta jalur non-TU (`langsung_dosen` dan `tanda_tangan_mandiri`).
   - Subjudul halaman juga masih mencetak nama program studi secara statis alih-alih mengikuti **Unit Akademik** akun yang sedang masuk.

2. **Kebocoran Daftar Jenis Dokumen di Ajukan Dokumen dan Pengajuan Massal:**
   - Pada menu **Ajukan Dokumen** (dan secara terkait pada **Pengajuan Massal**), **Staff TU Program Studi** melihat serta dapat mengirimkan **Jenis Dokumen** milik program studi saudara, jenis sistem tersembunyi *Pengajuan Lainnya ke Dosen*, serta kategori non-pejabat (`langsung_dosen` dan `tanda_tangan_mandiri`), baik pada dropdown antarmuka maupun pada validasi sisi server.

3. **Kebocoran Cakupan Subjek Pemohon Mahasiswa:**
   - Pada bagian **Atas Nama → Mahasiswa** di menu **Ajukan Dokumen**, **Staff TU Program Studi** melihat dan dapat memilih **Mahasiswa** dari program studi lain dalam satu jurusan yang sama (misalnya **Staff TU Program Studi** Teknik Informatika dapat melihat mahasiswa RKS, TKJ, TMD, dan TMJ), dan sisi server pun menerima pengajuan lintas program studi tersebut.

4. **Ketidakseragaman Label Unit dan Keterbatasan Pencarian Subjek Pemohon Dosen:**
   - Pada bagian **Atas Nama → Dosen** di menu **Ajukan Dokumen**, **Staff TU Program Studi** melihat label unit yang bercampur antara nama Jurusan dan nama program studi asal dosen (seperti *Teknik Multimedia Digital* dan *Teknik Multimedia dan Jaringan*), padahal dalam operasional kampus setiap **Dosen** dalam satu jurusan dapat dilayani suratnya oleh **Staff TU Program Studi** maupun **Staff TU Jurusan** dalam cakupan jurusan induknya.
   - Selain itu, pencarian dosen belum mencocokkan NIDN meskipun teks penuntun menyatakan NIP/NIDN, belum menyertakan dosen yang terafiliasi ke jurusan melalui afiliasi sekunder, dan penyimpanan unit dokumen masih mengikuti unit homebase prodi dosen alih-alih Jurusan induknya.

5. **Overflow Tampilan dan Label Berlebih pada Alur Dokumen di Pengajuan Massal:**
   - Pada menu **Pengajuan Massal** bagian **Alur Dokumen**, dropdown pemilihan pejabat di setiap baris langkah menampilkan teks lengkap berbentuk gabungan jabatan, nama dosen, dan nama unit sehingga terlalu panjang dan meluber ke sisi kanan menembus area kartu *Ringkasan*, menyembunyikan kontrol tindakan (*ACC / Tanda Tangan*, geser urutan, hapus langkah).
   - Selain itu, cakupan pilihan pejabat pada **Pengajuan Massal** sebelumnya dipersempit untuk **Staff TU Program Studi** (tidak setara dengan **Ajukan Dokumen**), serta terdapat ketidakselarasan kontrak pemanggilan data langkah default, atribut unit pejabat, dan pencarian mahasiswa per cakupan unit.

6. **Filter Tanggal Tidak Berfungsi dan Ketiadaan Isolasi Unit pada Buku Besar Arsip:**
   - Pada menu **Arsip Surat** (**Buku Besar Arsip**), komponen filter **Tanggal** hanya berupa elemen statis yang tidak dapat diklik maupun memfilter data.
   - Halaman **Buku Besar Arsip** belum menerapkan isolasi **Unit Akademik** untuk **Staff TU Program Studi** maupun **Staff TU Jurusan** (baik pada tabel, kartu statistik, badge tab, maupun endpoint detail drawer).
   - Dropdown filter **Prodi** dan **Jenis Dokumen** masih berisi daftar statis terbatas yang tidak dimuat dari basis data, dropdown **Prodi** tetap muncul untuk **Staff TU Program Studi**, dan subjudul halaman masih tertulis statis *"mahasiswa Teknik Informatika"*.

## Solution

Menyelaraskan aturan cakupan **Unit Akademik** sesuai [GLOSSARY.md](../../GLOSSARY.md), [ADR-0002](../../docs/adr/0002-pemisahan-pembuat-dan-subjek-pemohon-dokumen.md), [ADR-0008](../../docs/adr/0008-arsip-transaksional-audit-dan-notifikasi.md), [ADR-0010](../../docs/adr/0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md), dan [ADR-0013](../../docs/adr/0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md) di seluruh layar operasional **Staff TU** beserta perbaikan antarmuka dan fungsionalitas **Buku Besar Arsip**:

1. **Penyelarasan Dropdown Jenis Dokumen pada Antrean Dokumen:**
   - Memfilter opsi **Jenis Dokumen** di **Antrean Dokumen** agar sejalan dengan **Lingkup Pemeriksaan** antrean yang sebenarnya: **Staff TU Program Studi** hanya melihat jenis berlingkup `prodi` milik prodi sendiri, jurusan induk, atau global; **Staff TU Jurusan** melihat jenis berlingkup `jurusan` dan `prodi` dalam cakupan jurusannya serta global; jalur `langsung_dosen`, `tanda_tangan_mandiri`, dan jenis sistem *Pengajuan Lainnya ke Dosen* dikecualikan. Subjudul halaman menampilkan nama **Unit Akademik** Staff TU secara dinamis.

2. **Penyelarasan Jenis Dokumen pada Ajukan Dokumen dan Pengajuan Massal:**
   - Memfilter opsi dan validasi backend **Jenis Dokumen** agar hanya menyertakan kategori `pejabat` yang relevan dengan unit Staff TU (**Staff TU Program Studi**: prodi sendiri + jurusan induk + global, tanpa prodi saudara; **Staff TU Jurusan**: jurusan + seluruh prodi di bawahnya + global) serta mengecualikan jenis sistem *Pengajuan Lainnya ke Dosen*, `langsung_dosen`, dan `tanda_tangan_mandiri`.

3. **Isolasi Subjek Pemohon Mahasiswa dan Cakupan Jurusan Subjek Pemohon Dosen:**
   - Membatasi pencarian dan validasi backend **Subjek Pemohon: Mahasiswa** secara ketat ke unit program studi sendiri bagi **Staff TU Program Studi**, sementara **Staff TU Jurusan** tetap mencakup seluruh program studi di bawah jurusannya.
   - Memastikan pencarian dan validasi **Subjek Pemohon: Dosen** bagi **Staff TU Program Studi** maupun **Staff TU Jurusan** mencakup seluruh **Dosen** dalam satu Jurusan induk (baik homebase jurusan, homebase prodi mana pun di bawah jurusan tersebut, maupun afiliasi sekunder), mendukung pencarian nama, NIP, dan NIDN, serta menyimpan unit dokumen atas nama **Dosen** sebagai ID Jurusan induk. Pada dropdown, **Staff TU Program Studi** melihat subtitle seragam berupa nama Jurusan induk, sedangkan **Staff TU Jurusan** melihat nama **Unit Akademik** asli (prodi/jurusan) dosennya.

4. **Perbaikan Alur Dokumen di Pengajuan Massal dan Kesetaraan Akses Pejabat:**
   - Menampilkan **nama dosen saja** pada dropdown pejabat di setiap baris langkah **Alur Dokumen** pada **Pengajuan Massal** (sementara modal *Tambah Langkah* tetap menampilkan format `Jabatan — Nama Dosen`) serta memperbaiki tata letak CSS flex agar dropdown terpotong rapi (*ellipsis*) dan kontrol aksi tidak pernah meluber ke sisi kanan.
   - Menyamakan cakupan pilihan pejabat pada **Tahapan Persetujuan Dokumen** antara **Staff TU Program Studi** dan **Staff TU Jurusan** (seluruh pejabat dalam satu Jurusan induk) di **Ajukan Dokumen** maupun **Pengajuan Massal**, serta menyelaraskan kontrak pemanggilan data langkah default, unit pejabat, dan pencarian mahasiswa.

5. **Fungsionalisasi Filter Tanggal, Isolasi Unit, dan Filter Dinamis pada Buku Besar Arsip:**
   - Mengganti elemen statis **Tanggal** menjadi dropdown popover interaktif dengan preset cepat (*Semua*, *Hari ini*, *7 hari terakhir*, *30 hari terakhir*, *Bulan ini*) dan input rentang tanggal kustom (*Dari – Sampai*), memfilter berdasarkan tanggal efektif dokumen, meneruskan parameter filter ke tautan tab dan paginasi, serta otomatis mengalihkan filter **Tahun** ke *Semua* bila rentang kustom melintasi atau berada di luar tahun aktif.
   - Menerapkan isolasi **Unit Akademik** di **Buku Besar Arsip** (tabel, hitungan kartu & tab, serta proteksi akses detail drawer): arsip **Mahasiswa** ketat per prodi bagi **Staff TU Program Studi** (seluruh prodi jurusan bagi **Staff TU Jurusan**), sedangkan arsip **Dosen** dan `unit_internal` dicakupkan ke Jurusan induk yang sama bagi kedua tingkat Staff TU.
   - Memuat dropdown **Jenis Dokumen** secara dinamis dari basis data (difilter akurat dengan ID jenis dokumen), memuat dropdown **Prodi** secara dinamis hanya untuk **Staff TU Jurusan** (disembunyikan bagi **Staff TU Program Studi**), serta menjadikan subjudul halaman dinamis sesuai nama **Unit Akademik** pengguna.

## User Stories

1. As a **Staff TU Program Studi**, I want the **Jenis Dokumen** filter dropdown in **Antrean Dokumen** to show only active `prodi`-scoped document types belonging to my own program studi, my parent jurusan, or global scope, so that I am not distracted by other prodis' document types or non-TU workflows.
2. As a **Staff TU Program Studi** of Teknik Informatika, I want *Surat Pengantar Magang — RKS*, *— TKJ*, *— TMD*, and *— TMJ* to be absent from the **Antrean Dokumen** dropdown while *Surat Pengantar Magang — TI* and *Surat Persetujuan MBKM* remain selectable, so that every filter option reflects documents that can actually enter my queue.
3. As a **Staff TU Program Studi**, I want non-TU workflows (*Persetujuan Pembimbing Tugas Akhir*, *Surat Bebas Perpustakaan / Mandiri*, and *Pengajuan Lainnya ke Dosen*) excluded from the **Antrean Dokumen** dropdown, so that the filter list never offers document types that bypass Staff TU verification.
4. As a **Staff TU Jurusan**, I want the **Jenis Dokumen** filter dropdown in **Antrean Dokumen** to show active `jurusan`-scoped and `prodi`-scoped document types under my jurusan (plus global scope) while excluding other jurusans and non-TU workflows, so that I can filter both jurusan-level and child-prodi queues accurately.
5. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want the page subtitle on **Antrean Dokumen** to display my actual **Unit Akademik** name dynamically rather than a hardcoded program studi name, so that every unit sees accurate contextual copy.
6. As a **Staff TU Program Studi**, I want the **Jenis Dokumen** dropdown in **Ajukan Dokumen** to list only active `pejabat`-category document types belonging to my own program studi, my parent jurusan, or global scope, so that I cannot accidentally pick another prodi's internship letter or hidden system types.
7. As a **Staff TU Program Studi**, I want *Pengajuan Lainnya ke Dosen*, `langsung_dosen`, and `tanda_tangan_mandiri` document types hidden from **Ajukan Dokumen**, so that I only create official staff-submitted documents that belong to formal approval routes.
8. As a **Staff TU Program Studi**, I want the server to reject form submissions in **Ajukan Dokumen** if a tampered request submits a sibling prodi's **Jenis Dokumen** or an excluded category, so that unit boundaries are enforced on the backend and not only in the UI.
9. As a **Staff TU Jurusan**, I want the **Jenis Dokumen** dropdown and server validation in **Ajukan Dokumen** to allow active `pejabat`-category document types belonging to my jurusan, all child prodis under my jurusan, and global scope while rejecting other jurusans and excluded categories, so that I can submit on behalf of any unit under my jurusan safely.
10. As a **Staff TU Program Studi**, I want the **Jenis Dokumen** dropdown and backend validation in **Pengajuan Massal** to follow the exact same unit and `pejabat`-category rules as **Ajukan Dokumen**, so that mass submissions cannot target invalid or hidden system document types.
11. As a **Staff TU Program Studi**, I want the **Atas Nama → Mahasiswa** searchable dropdown in **Ajukan Dokumen** to list only active **Mahasiswa** enrolled in my own program studi, so that I never select a student from another prodi.
12. As a **Staff TU Program Studi**, I want the server to reject a submission in **Ajukan Dokumen** if a request attempts to submit on behalf of a **Mahasiswa** from another program studi, so that student data isolation cannot be bypassed.
13. As a **Staff TU Jurusan**, I want the **Atas Nama → Mahasiswa** searchable dropdown and server validation in **Ajukan Dokumen** to include active **Mahasiswa** across all program studi under my jurusan (and exclude other jurusans), so that I can assist students from any prodi in my department.
14. As a **Staff TU Program Studi**, I want the **Atas Nama → Dosen** searchable dropdown in **Ajukan Dokumen** to list all active **Dosen** under my parent jurusan regardless of which child program studi is their homebase, so that I can process real-world requests where a lecturer from another prodi in the same jurusan asks my TU office for a letter.
15. As a **Staff TU Program Studi**, I want every **Dosen** listed in the **Atas Nama → Dosen** dropdown to display my parent jurusan's **Unit Akademik** name beside their NIP, so that the dropdown presents uniform department-level framing without confusing prodi labels.
16. As a **Staff TU Jurusan**, I want the **Atas Nama → Dosen** searchable dropdown in **Ajukan Dokumen** to list all active **Dosen** under my jurusan while displaying each lecturer's actual **Unit Akademik** (their prodi name, or the jurusan name if their homebase is the jurusan), so that as department admin I can distinguish each lecturer's home prodi.
17. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want searching in the **Atas Nama → Dosen** dropdown to match by name, NIP, or NIDN and to include lecturers affiliated with my jurusan via secondary affiliations, so that every eligible lecturer in my department can be found reliably.
18. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want documents submitted on behalf of a **Dosen** to be stored with `applicant_academic_unit_id` set to the parent jurusan ID, so that department-wide visibility and **Buku Besar Arsip** scoping for lecturer letters remain consistent across all Staff TU accounts in that jurusan.
19. As a **Staff TU Program Studi**, I want to have the same approver/official selection scope in **Alur Dokumen** (both in **Ajukan Dokumen** and **Pengajuan Massal**) as **Staff TU Jurusan** across all active officials in my parent jurusan, so that I can configure any required verifier or signer in my department without artificial restrictions.
20. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want each step's approver dropdown in **Alur Dokumen** on **Pengajuan Massal** to display only the lecturer's name (since the role heading is already shown above it), so that the row is clean and easy to read.
21. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want the **Tambah Langkah** modal in **Pengajuan Massal** to keep displaying `Jabatan — Nama Dosen`, so that I can identify which structural role I am adding before inserting the step.
22. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want long lecturer names in **Alur Dokumen** on **Pengajuan Massal** to truncate cleanly inside the left card without overflowing into the *Ringkasan* sidebar or hiding the action dropdown and step reorder/delete buttons, so that the workflow editor remains fully usable at desktop and tablet widths.
23. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want **Pengajuan Massal** route resolution and student NIM lookup to honor unit scope and accurate unit IDs for officials and default routes, so that batch validation and submission behave predictably across units.
24. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want the **Tanggal** button on **Buku Besar Arsip** (*Arsip Surat*) to open an interactive dropdown popover offering quick presets (*Semua*, *Hari ini*, *7 hari terakhir*, *30 hari terakhir*, *Bulan ini*) and custom date range inputs (*Dari – Sampai*), so that I can filter archived letters by date.
25. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want the **Tanggal** filter on **Buku Besar Arsip** to evaluate each document's effective archive date (`finalized_at`, falling back to `allocated_at`, `updated_at`, and `submitted_at`), so that *Selesai*, *Menunggu TTD*, and *Dibatalkan* letters are all filtered accurately without disappearing unexpectedly.
26. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want the active **Tanggal** filter to update the archive table and all four status tab counters while keeping the four top summary metric cards scoped to the active **Tahun** (within my unit scope), so that summary behavior stays consistent with other filters.
27. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want selecting a custom date range that spans across years or falls outside the currently selected **Tahun** to automatically switch the **Tahun** filter to *Semua*, so that my date query does not silently return zero rows due to a conflicting year filter.
28. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want active **Tanggal** filter parameters to persist when I switch status tabs or navigate pagination links on **Buku Besar Arsip**, so that my date filter is not lost while browsing pages.
29. As a **Staff TU Program Studi**, I want **Buku Besar Arsip** (table rows, metric cards, tab counts, and detail drawer endpoint) to show only **Mahasiswa** letters from my own program studi, while showing **Dosen** letters (including those originating from **Tiket Permintaan Dosen**) and `unit_internal` letters from my parent jurusan scope, so that student privacy across prodis is protected while shared department lecturer archives remain accessible.
30. As a **Staff TU Jurusan**, I want **Buku Besar Arsip** (table rows, metric cards, tab counts, and detail drawer endpoint) to show all **Mahasiswa**, **Dosen**, and `unit_internal` letters belonging to my jurusan and all its child prodis while blocking access to other jurusans, so that department archives stay isolated per jurusan.
31. As a **Staff TU Program Studi**, I want the **Prodi** filter dropdown on **Buku Besar Arsip** to be hidden because my student archive scope is already locked to my own program studi, so that the filter bar is uncluttered and free of misleading options.
32. As a **Staff TU Jurusan**, I want the **Prodi** filter dropdown on **Buku Besar Arsip** to be populated dynamically from all active child program studi under my jurusan (including TI, TMD, TMJ, RKS, TKJ, or my own jurusan's prodis), so that no prodi is missing or hardcoded.
33. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want the **Jenis Dokumen** filter dropdown on **Buku Besar Arsip** to be populated dynamically from the `document_types` master table (scoped identically to **Ajukan Dokumen**) and filter accurately by document type ID rather than brittle keyword matching, so that newly created or unit-specific document types can be filtered reliably.
34. As a **Staff TU Program Studi** or **Staff TU Jurusan**, I want the subtitle on **Buku Besar Arsip** to reflect my actual **Unit Akademik** name and archive role rather than hardcoded *"mahasiswa Teknik Informatika"*, so that the page accurately reflects both student and lecturer archives for my unit.
35. As a **Staff TU Program Studi** attempting to fetch the detail drawer JSON endpoint for a document outside my unit scope (e.g., another prodi's student letter or another jurusan's letter), I want the server to deny access and return a not-found/forbidden failure response, so that direct API calls cannot leak out-of-scope archives.

## Implementation Decisions

- **Pemisahan Konteks Cakupan pada Model StaffSubmission (Mengacu ADR-0013):**
  - Konteks Staff TU (`staffContext`) diperkaya secara eksplisit membedakan tiga jenis cakupan unit yang sebelumnya tercampur dalam satu array `unit_ids`:
    - **Cakupan unit sendiri + jurusan induk** (untuk **Jenis Dokumen** milik **Staff TU Program Studi**: `[unit_id, jurusan_id]`; sedangkan **Staff TU Jurusan** tetap `[jurusan_id, ...child_prodi_ids]`).
    - **Cakupan pemohon Mahasiswa** (**Staff TU Program Studi**: `[unit_id]` saja; **Staff TU Jurusan**: `[jurusan_id, ...child_prodi_ids]`).
    - **Cakupan satu Jurusan induk penuh** (`[jurusan_id, ...child_prodi_ids]`) yang tetap digunakan bersama oleh kedua tingkat Staff TU untuk **Subjek Pemohon: Dosen** dan daftar pilihan pejabat pada **Alur Dokumen** (`positionsFor`), ditambah penyimpanan `jurusan_name` agar label jurusan induk tersedia langsung.
  - Metode pengambilan **Jenis Dokumen** pada model `StaffSubmission` menerima parameter unit cakupan yang sesuai, membatasi hanya `is_active = 1`, `category = 'pejabat'`, dan `code <> 'SYS-LAINNYA-DOSEN'`. Validasi pada controller **Ajukan Dokumen** dan **Pengajuan Massal** memakai sumber data terfilter yang sama agar batas unit dan kategori terjaga di sisi server.
  - Metode `positionsFor` pada model `StaffSubmission` melengkapi kolom `academic_unit_id` agar resolusi rute per mahasiswa pada **Pengajuan Massal** dapat mencocokkan unit pejabat secara akurat tanpa kehilangan kunci atribut.
  - Metode `defaultStepsFor` dan `findStudentByNim` pada model `StaffSubmission` diselaraskan tanda tangannya (opsional dengan nilai bawaan agar kompatibel mundur) untuk menghormati cakupan unit saat melakukan fallback pejabat dan pencarian mahasiswa pada **Pengajuan Massal**.

- **Cakupan Jenis Dokumen pada Antrean Dokumen:**
  - Model `DocumentType` menyediakan metode terdedikasi untuk mengambil daftar **Jenis Dokumen** filter **Antrean Dokumen** berdasarkan `(unitId, unitType)`:
    - Untuk `prodi`: `is_active = 1`, `category = 'pejabat'`, `code <> 'SYS-LAINNYA-DOSEN'`, `review_scope = 'prodi'`, dan `academic_unit_id` bernilai `NULL`, `unitId`, atau `parent_id` (jurusan induk).
    - Untuk `jurusan`: `is_active = 1`, `category = 'pejabat'`, `code <> 'SYS-LAINNYA-DOSEN'`, `review_scope IN ('jurusan', 'prodi')`, dan `academic_unit_id` bernilai `NULL`, `unitId`, atau salah satu prodi anak di bawah `unitId`.
  - Controller **Antrean Dokumen** mengganti pemanggilan `getActiveTypes()` tanpa argumen dengan metode terfilter tersebut, dan view **Antrean Dokumen** merender subjudul dinamis menggunakan nama **Unit Akademik** dari konteks Staff TU yang sedang login.

- **Pencarian, Label Tampilan, dan Penyimpanan Subjek Pemohon (Mahasiswa & Dosen):**
  - Endpoint pencarian pemohon dan validasi penyimpanan pada controller **Ajukan Dokumen** memilih cakupan unit berdasarkan `subject_type`: untuk `mahasiswa` menggunakan cakupan mahasiswa (ketat prodi sendiri bagi **Staff TU Program Studi**; seluruh prodi di jurusan bagi **Staff TU Jurusan**), sedangkan untuk `dosen` menggunakan cakupan seluruh Jurusan induk bagi kedua tingkat Staff TU.
  - Kueri pencarian `dosen` pada model `StaffSubmission` menyertakan dosen yang `academic_unit_id`-nya berada dalam cakupan jurusan induk **atau** memiliki baris afiliasi pada tabel `lecturer_affiliations` di dalam cakupan jurusan induk tersebut (dideduplikasi per dosen), serta mencocokkan kata kunci pencarian terhadap `name`, `nip`, dan `nidn` secara tidak peka huruf besar/kecil (`ILIKE`).
  - Format subtitle (`meta`) untuk hasil pencarian `dosen` menyesuaikan peran Staff TU yang memanggil: bagi **Staff TU Program Studi** selalu menampilkan nama **Unit Akademik** Jurusan induknya (`NIP — Nama Jurusan`), sedangkan bagi **Staff TU Jurusan** menampilkan nama **Unit Akademik** asli dosen tersebut (`NIP — Nama Prodi/Jurusan Asli`).
  - Saat `SubmissionController::store` menyimpan pengajuan baru dengan `applicant_type = 'dosen'`, nilai `applicant_academic_unit_id` ditetapkan ke **ID Jurusan induk** (`jurusan_id`) sehingga data tersimpan konsisten dengan cakupan jurusan.

- **Perbaikan Alur Dokumen pada Pengajuan Massal:**
  - Controller **Pengajuan Massal** menggunakan cakupan **Jenis Dokumen** yang sama dengan **Ajukan Dokumen** (hanya kategori `pejabat` sesuai unit Staff TU), menggunakan cakupan **Mahasiswa** ketat per prodi untuk **Staff TU Program Studi** (seluruh prodi di jurusan untuk **Staff TU Jurusan**), dan menggunakan cakupan penuh Jurusan induk untuk daftar pejabat `positionsFor` agar setara dengan **Ajukan Dokumen**.
  - Pada tampilan **Pengajuan Massal**, fungsi render baris langkah **Alur Dokumen** mencetak hanya `holder_name` (**nama dosen saja**) pada opsi dropdown pejabat di dalam baris langkah, sementara dropdown di modal *Tambah Langkah* mempertahankan format `Jabatan — Nama Dosen`.
  - Pada stylesheet **Pengajuan Massal**, kontainer flex kolom kiri, item langkah, bagian kiri langkah, info langkah, dan baris pengguna diberi `min-width: 0`, ikon pengguna dan kontainer tombol kanan diberi `flex-shrink: 0`, serta elemen `<select>` pejabat pada baris langkah dibatasi `max-width: 100%; min-width: 0; overflow: hidden; text-overflow: ellipsis;` sehingga dropdown tidak pernah meluber ke kanan menembus kartu *Ringkasan*.

- **Pembenahan Buku Besar Arsip (Isolasi Unit, Filter Dinamis, dan Popover Tanggal):**
  - **Kompatibilitas Mundur Model Archive**: Seluruh parameter baru pada metode `Archive` (`getArchives`, `countArchives`, `getCounts`, `getDetail`) bersifat opsional dengan nilai bawaan agar seluruh pengujian unit eksisting yang memanggil model tanpa parameter cakupan/tanggal tetap berjalan tanpa perubahan destruktif.
  - **Isolasi Unit di Kueri Arsip & Drawer**: Model `Archive` bergabung ke tabel `documents` (dan `academic_units`) untuk membaca `applicant_academic_unit_id`, `document_type_id`, dan `parent_id` secara akurat tanpa memaksa perubahan breaking pada kontrak view `v_buku_besar_arsip` yang sudah ada. Saat konteks cakupan Staff TU diberikan:
    - Untuk **Staff TU Program Studi** (`unit_id`, `jurusan_id`): baris `applicant_type = 'mahasiswa'` wajib memiliki unit efektif = `unit_id`; sedangkan baris `applicant_type IN ('dosen', 'unit_internal')` wajib berada dalam cakupan `jurusan_id` (unit = `jurusan_id` atau `parent_id = jurusan_id`).
    - Untuk **Staff TU Jurusan** (`jurusan_id`): seluruh jenis pemohon wajib berada dalam cakupan `jurusan_id` (unit = `jurusan_id` atau `parent_id = jurusan_id`).
    - Endpoint detail drawer memvalidasi dokumen terhadap aturan isolasi yang sama dan menolak akses lintas unit (mengembalikan status error/tidak ditemukan).
  - **Filter Dinamis `Prodi` dan `Jenis Dokumen`**:
    - Controller **Arsip Surat** memuat daftar `documentTypes` dinamis menggunakan metode cakupan **Jenis Dokumen** yang sama dengan **Ajukan Dokumen**, dan untuk **Staff TU Jurusan** memuat daftar `prodiOptions` dinamis dari tabel `academic_units` (`type = 'prodi' AND parent_id = jurusan_id AND is_active = 1`).
    - Filter `doc_type` menerima ID integer `document_type_id` (sambil tetap mempertahankan kompatibilitas fallback string lama bila ada panggilan uji lama).
    - Filter `prodi` menerima ID unit prodi (atau kode unit) dan hanya dirender serta diproses untuk **Staff TU Jurusan**; bagi **Staff TU Program Studi**, dropdown `Prodi` disembunyikan dan parameter `prodi` dari URL diabaikan agar tidak dapat mem-bypass isolasi prodi.
    - Subjudul halaman **Buku Besar Arsip** dirender dinamis berdasarkan nama **Unit Akademik** Staff TU yang login.
  - **Filter Tanggal (Popover Preset + Rentang Kustom)**:
    - Menambahkan parameter query `date_preset` (`semua` | `today` | `7d` | `30d` | `this_month` | `custom`), `date_from` (`YYYY-MM-DD`), dan `date_to` (`YYYY-MM-DD`).
    - Acuan tanggal efektif di SQL menggunakan ekspresi `DATE(COALESCE(a.finalized_at, a.allocated_at, a.updated_at, a.submitted_at))` sehingga dokumen berstatus `signed`, `waiting_signature`, `rejected`, maupun `withdrawn` semuanya dapat disaring dengan akurat.
    - Apabila rentang tanggal valid terdeteksi melintasi lebih dari satu tahun atau berada pada tahun yang berbeda dari parameter `year` aktif, controller otomatis menyesuaikan `year` menjadi `semua` sebelum menjalankan kueri sehingga hasil tidak kosong mendadak.
    - Parameter filter tanggal diterapkan pada daftar tabel dan hitungan keempat tab status, sedangkan keempat kartu statistik atas tetap menampilkan ringkasan per `year` aktif (di dalam isolasi unit Staff TU).
    - Antarmuka dropdown **Tanggal** diganti menjadi tombol pemicu popover yang menampilkan label ringkas status filter aktif (mis. *Tanggal: Semua*, *Tanggal: 7 hari terakhir*, atau *Tanggal: 01 Nov – 15 Nov 2026*), berisi tombol preset cepat (langsung submit) dan form input dua tanggal (*Dari* & *Sampai* + tombol *Terapkan* & *Reset*). Seluruh parameter tanggal diteruskan ke URL tab status dan kontrol paginasi.

## Testing Decisions

- **Prinsip Pengujian yang Baik:**
  - Pengujian hanya memverifikasi **perilaku eksternal yang dapat diamati** — HTML/JSON respons controller, penegakan penolakan validasi sisi server, baris data tersimpan pada basis data PostgreSQL nyata, dan aturan tampilan kontrak DOM/CSS — bukan mengunci detail internal struktur kueri atau nama variabel lokal.
  - Pengujian wajib membuktikan **batas isolasi positif maupun negatif** menggunakan minimal 3 aktor Staff TU nyata dari data seeder: **Staff TU Program Studi** (Teknik Informatika), **Staff TU Jurusan** (JTIK), dan **Staff TU** jurusan berbeda (mis. Jurusan Teknik Mesin).
  - Data transaksional sementara yang dibuat selama uji wajib dibersihkan secara rapi (transaksi rollback atau cleanup terisolasi dengan mode pemeliharaan yang sesuai ADR-0012) agar tidak mencemari basis data.

- **Modul yang Akan Diuji:**
  1. **Antrean Dokumen Staff TU** (`DocumentQueueController` + `DocumentType`): verifikasi opsi dropdown **Jenis Dokumen** dan subjudul dinamis untuk Staff TU Prodi TI vs Staff TU Jurusan JTIK vs Staff TU JTM.
  2. **Ajukan Dokumen Staff TU** (`SubmissionController` + `StaffSubmission`): verifikasi opsi dropdown **Jenis Dokumen**, penolakan submit jenis dokumen prodi lain / `SYS-LAINNYA-DOSEN`, isolasi pencarian & validasi `store()` untuk **Subjek Pemohon: Mahasiswa**, cakupan jurusan + pencarian NIP/NIDN + afiliasi + perbedaan label unit (Jurusan untuk Prodi vs unit asli untuk Jurusan) + penyimpanan `applicant_academic_unit_id = jurusan_id` untuk **Subjek Pemohon: Dosen**, serta kesetaraan daftar pejabat **Alur Dokumen**.
  3. **Pengajuan Massal Staff TU** (`BatchSubmissionController` + tampilan & CSS **Pengajuan Massal**): verifikasi cakupan **Jenis Dokumen**, kesetaraan daftar pejabat **Alur Dokumen**, label opsi dropdown baris langkah hanya menampilkan nama dosen saja sementara modal *Tambah Langkah* mempertahankan jabatan, keberadaan aturan CSS pencegahan overflow flex, serta kontrak resolusi rute/pencarian mahasiswa.
  4. **Buku Besar Arsip Staff TU** (`ArchiveController` + `Archive` + tampilan **Arsip Surat**): verifikasi isolasi unit untuk `mahasiswa` vs `dosen` vs `unit_internal` di daftar, metrik kartu/tab, dan proteksi drawer JSON; visibilitas dinamis dropdown `Prodi` & `Jenis Dokumen`; filter `Tanggal` untuk seluruh preset, rentang kustom, auto-switch `Tahun → Semua` saat lintas tahun, propagasi query ke tautan tab & paginasi; serta regresi penuh seluruh suite pengujian arsip eksisting.
  5. **Verifikasi Visual Browser (Akhir Implementasi)**: pengecekan langsung pada halaman **Pengajuan Massal** (memastikan nol overflow horizontal di kartu *Alur Dokumen*) dan **Buku Besar Arsip** (interaksi buka/tutup/pilih preset & rentang kustom pada popover **Tanggal**).

- **Prior Art di Repositori:**
  - Eksekusi controller dalam proses PHP terisolasi terhadap PostgreSQL nyata mengikuti pola `IsolatedPhpRunner`, `Ticket09AuthorizationAndScopeTest`, `StaffArchiveAndBatchResultTest`, dan `MahasiswaSubmissionScopingTest`.
  - Pengujian kontrak DOM tampilan dan aturan CSS mengikuti pola `StaffArchiveViewTest` dan `StaffSubmissionDeclarationValidationTest`.

## Out of Scope

- Perubahan alur atau isolasi pada menu **Permintaan Dosen** (tiket tanpa dokumen resmi tetap berada di modul Permintaan Dosen dan tidak digabung sebagai baris baru ke view `v_buku_besar_arsip`).
- Perubahan hak akses pengelolaan master **Jenis Dokumen** (tetap eksklusif untuk **Staff TU Jurusan** sebagaimana sudah berlaku).
- Penambahan atau penghapusan istilah pada `GLOSSARY.md` (seluruh terminologi domain yang dibutuhkan sudah tersedia).
- Perubahan modul portal **Mahasiswa**, **Dosen**, maupun **Master Admin**.

## Further Notes

- Keputusan arsitektural cakupan lintas-peran pada spesifikasi ini telah dicatat pada [ADR-0013](../../docs/adr/0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md), termasuk konteks operasional lapangan mengapa **Dosen** dicakupkan satu jurusan penuh (dosen lintas prodi dalam satu jurusan dapat meminta pembuatan surat kepada **Staff TU Program Studi** mana pun dalam jurusan yang sama).
- Saat memodifikasi metode model `Archive` dan variabel view **Buku Besar Arsip**, pertahankan nilai bawaan yang kompatibel mundur agar `StaffArchiveViewTest` dan `StaffArchiveAndBatchResultTest` tetap hijau tanpa memerlukan pemutusan kontrak.
