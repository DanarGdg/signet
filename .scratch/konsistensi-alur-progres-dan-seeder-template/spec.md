# Spec: Konsistensi Alur Dokumen, Progres Pengajuan, dan Penyelarasan Seeder Template

Status: ready-for-agent

## Problem Statement

Pengguna lintas peran di SIGNET saat ini menemukan ketidakkonsistenan data, tampilan kolom progres, komponen `Alur dokumen`, serta ketergantungan pada berkas contoh lawas yang tidak selaras dengan template resmi:

1. **Ketidakkonsistenan Kolom `Progres` pada Modul `Mahasiswa`:**
   - Tabel `Dokumen Terbaru` di **Beranda** selalu menampilkan `Langkah X dari 4` secara statis, bahkan untuk dokumen **Tanda Tangan Mandiri** yang sudah berstatus `Selesai` (seperti `MND-2026-0038` yang tampil `Langkah 1 dari 4`) maupun dokumen `Surat Rekomendasi Lomba` (`PGJ-2026-0232`).
   - Halaman **Dokumen Saya — Dalam Proses** menampilkan `Langkah 1 dari 2` untuk dokumen yang sama (`PGJ-2026-0232`), sedangkan **Detail Dokumen** menampilkan 3 item pada kartu `Alur dokumen` (`Kaprodi`, `Kajur`, `Selesai & Terbit`).
   - Tabel **Perlu Revisi** jatuh ke angka bawaan statis ketika baris **Tahapan Persetujuan Dokumen** kosong di basis data.

2. **Ketidakakuratan Kartu `Alur dokumen` pada Halaman Detail (`Mahasiswa`, `Staff TU`, dan `Dosen`):**
   - Saat dokumen ber-lingkup **Staff TU** masih berada pada tahap pemeriksaan awal (`checking_staff`), baris **Staff TU** belum tersimpan di tabel **Tahapan Persetujuan Dokumen** (baru disisipkan ketika dokumen diteruskan), sehingga kartu `Alur dokumen` **Mahasiswa** menghilangkan langkah `Diperiksa TU` dan justru menandai langkah pejabat pertama (`Kaprodi`) sebagai aktif.
   - Pada beberapa dokumen berstatus `Selesai` maupun seluruh dokumen berstatus `Perlu Revisi` / `Ditolak` di seeder dasar, baris **Tahapan Persetujuan Dokumen** tidak tersedia, sehingga halaman detail hanya menampilkan node penutup `Selesai & Terbit` tanpa riwayat alur langkahnya.
   - Dokumen **Tanda Tangan Mandiri** tidak memiliki langkah persetujuan pejabat, sehingga kartu `Alur dokumen` hanya menampilkan `✓ Selesai & Terbit` tanpa menampilkan langkah penandatanganan mandiri.
   - Node penutup `Selesai & Terbit` / `Selesai` belum seragam antarperan: halaman detail **Mahasiswa** dan **Staff TU (Pengajuan Saya)** menampilkan angka urutan saat menunggu, halaman detail **Dosen** memakai ikon bendera, sedangkan **Antrean Dokumen Staff TU** memakai ikon *checklist*. Selain itu, **Dosen** selalu menyisipkan langkah `Diperiksa TU` untuk semua jalur pejabat meskipun **Lingkup Pemeriksaan** bernilai `none`.

3. **Berkas Contoh Lawas & Ketidakselarasan Seeder:**
   - Seluruh dokumen transaksi pada seeder dasar, seeder pengujian, panduan pengujian, dan sejumlah unit test masih menunjuk ke berkas contoh generik `sample_template.pdf` di folder publik, bukan ke berkas PDF template resmi di penyimpanan template.
   - Data transaksi pada seeder dasar belum sepenuhnya selaras dengan **Jenis Dokumen** dan **Rute Persetujuan Default**-nya (contohnya `PGJ-2026-0232` bertipe `REC-LOMBA` memakai langkah `Kaprodi -> Kajur` alih-alih rute `REC-LOMBA` yaitu `Staff TU -> Kajur`, serta beberapa dokumen **Tanda Tangan Mandiri** bertipe `SBM-01` memakai judul yang tidak merujuk pada `Surat Bebas Perpustakaan / Mandiri`).

## Solution

Menyelaraskan model data alur persetujuan, perhitungan progres, komponen UI `Alur dokumen` lintas peran, dan berkas template seeder agar 100% bersumber dari basis data tanpa *fallback* *hardcoded*:

1. **Penghapusan `sample_template.pdf` & Penyelarasan Seeder Template:**
   - Menghapus berkas contoh generik `sample_template.pdf` dan memigrasikan seluruh referensi seeder, panduan, dan pengujian ke berkas PDF template resmi di direktori penyimpanan template sesuai **Jenis Dokumen** masing-masing.
   - Menyelaraskan judul, subjek, berkas versi, dan **Tahapan Persetujuan Dokumen** seluruh dokumen sampel di seeder (termasuk `PGJ-2026-0232` dan dokumen **Tanda Tangan Mandiri** `SBM-01`) dengan template serta **Rute Persetujuan Default** yang berlaku.

2. **Persistensi Lengkap **Tahapan Persetujuan Dokumen** di Basis Data (Tanpa Fallback Hardcoded):**
   - Menyimpan langkah **Staff TU** (`role_type = 'staff_tu'`, `step_order = 0`) ke **Tahapan Persetujuan Dokumen** sejak pengajuan pertama kali dibuat untuk seluruh **Jenis Dokumen** dengan **Lingkup Pemeriksaan** `prodi` atau `jurusan` (dan tidak menyimpannya untuk `none`, `langsung_dosen`, atau `tanda_tangan_mandiri`).
   - Memperbarui status langkah **Staff TU** tersebut menjadi `approved` saat diteruskan dan `rejected` saat ditolak atau dikembalikan untuk **Revisi Dokumen**.
   - Melengkapi baris **Tahapan Persetujuan Dokumen** pada seeder untuk seluruh dokumen berjalur pejabat maupun langsung ke dosen pada semua status (`checking_staff`, `in_verification`, `waiting_signature`, `signed`, `revision_needed`, `rejected`).
   - Menghapus seluruh *fallback* *hardcoded* pada query, controller, dan komponen tampilan tabel/detail di seluruh peran.

3. **Penyatuan Aturan Hitung `Progres` & Tampilan `Alur dokumen` Lintas Peran:**
   - Mendefinisikan total langkah `Y` sebagai jumlah langkah aksi nyata dokumen (`Diperiksa TU` bila ada + seluruh **Verifikator**/**Penandatangan**, atau `1` untuk **Tanda Tangan Mandiri**) tanpa menghitung node penutup `Selesai & Terbit`.
   - Menyeragamkan kolom `Progres` di tabel **Mahasiswa** (`Beranda`, `Dalam Proses`, `Perlu Revisi`) agar mencerminkan status nyata: `Langkah X dari Y` saat berjalan, `Selesai (Y dari Y)` saat selesai, dan `Berhenti di langkah X dari Y` saat perlu revisi, ditolak, atau ditarik.
   - Mempertahankan kolom visual rantai *pill* `Alur` di tabel **Staff TU** dan **Dosen** dengan sumber data **Tahapan Persetujuan Dokumen** yang sama persis, sehingga saat `checking_staff` hanya `Periksa` yang aktif (tidak mendahului langkah pejabat) dan jenis dengan `Lingkup Pemeriksaan` `none` tidak menampilkan `Periksa`.
   - Menyeragamkan kartu `Alur dokumen` pada halaman detail seluruh peran: **Mahasiswa** mulai langsung dari langkah kerja ke-`1` tanpa node `Diajukan`, **Staff TU** dan **Dosen** mempertahankan node `Diajukan` di atas langkah ke-`1`, dokumen **Tanda Tangan Mandiri** menampilkan langkah `Tanda Tangan Mandiri` dari data pemohon dan rekaman tanda tangan di basis data, serta node penutup `Selesai & Terbit` di seluruh peran selalu memakai ikon *checklist* tanpa angka.

## User Stories

1. As a **Mahasiswa**, I want the `Progres` column on the **Beranda** recent documents table to reflect the real workflow step count of each document rather than a hardcoded `dari 4`, so that I am never misled about how many steps my document requires.
2. As a **Mahasiswa**, I want the `Progres` column for a document to show the exact same step position and total steps across **Beranda** and **Dokumen Saya — Dalam Proses**, so that navigating between pages never shows conflicting progress numbers.
3. As a **Mahasiswa**, I want completed documents (including **Tanda Tangan Mandiri** documents) shown on **Beranda** to display `Selesai (Y dari Y)` in the `Progres` column instead of `Langkah 1 dari 4`, so that I immediately recognize that the document has finished its workflow.
4. As a **Mahasiswa**, I want documents that require **Revisi Dokumen** or experienced **Penolakan Dokumen** or **Penarikan Dokumen** to display `Berhenti di langkah X dari Y` consistently across **Beranda** and **Perlu Revisi**, so that I know precisely at which stage the submission stopped.
5. As a **Mahasiswa**, I want the `Alur dokumen` card on **Detail Dokumen** to include `Diperiksa TU` as active step `1` while my submission is under `checking_staff` review, so that the detail timeline matches the workflow preview I saw when submitting and matches the `Langkah 1 dari Y` progress shown in tables.
6. As a **Mahasiswa**, I want `Verifikator` and `Penandatangan` steps following `Diperiksa TU` to remain in waiting state while the document is still with **Staff TU**, so that I do not mistakenly think the document is already on the **Kaprodi** or **Kajur** queue.
7. As a **Mahasiswa**, I want documents in `Perlu Revisi` or `Ditolak` status to still display their full **Tahapan Persetujuan Dokumen** on **Detail Dokumen** with the rejecting/returning step highlighted in red and subsequent steps shown as pending/stopped, so that I can see the full route and exactly where it stopped instead of seeing only `Selesai & Terbit`.
8. As a **Mahasiswa**, I want completed (`Selesai`) documents on **Detail Dokumen** to display every completed step in `Alur dokumen` with checkmarks and timestamps before the `Selesai & Terbit` node, so that the approval trail is transparent for every finalized document.
9. As a **Mahasiswa**, I want **Tanda Tangan Mandiri** documents on **Detail Dokumen** to display the `1. Tanda Tangan Mandiri` step (with my name and signing timestamp from the database) before `Selesai & Terbit`, so that the detail timeline matches the self-sign submission flow instead of showing only a single `Selesai & Terbit` row.
10. As a **Mahasiswa**, I want the `Alur dokumen` card on **Detail Dokumen** to omit the redundant `Diajukan` node and begin directly at step `1`, while rendering the closing `Selesai & Terbit` node with a checklist icon (no step number), so that numbered steps align 1-to-1 with `Langkah X dari Y`.
11. As a **Staff TU**, I want the `staff_tu` review step to be persisted in **Tahapan Persetujuan Dokumen** from submission time whenever a **Jenis Dokumen** has `Lingkup Pemeriksaan` `prodi` or `jurusan`, so that rejecting or forwarding at step 1 updates a genuine database step record rather than relying on hardcoded UI fallbacks.
12. As a **Staff TU**, I want the `Alur` pill chain on **Antrean Dokumen** and **Pengajuan Saya** tables to read directly from persisted **Tahapan Persetujuan Dokumen** without static `Kaprodi`/`Kajur` fallback pills, so that customized routes and `review_scope = 'none'` documents render accurately.
13. As a **Staff TU**, I want the `Alur dokumen` card on both **Antrean Dokumen** detail and **Pengajuan Saya** detail to keep the unnumbered `Diajukan` indicator above step `1`, highlight only `Diperiksa TU` as active while status is `checking_staff`, and render the closing `Selesai & Terbit` node with a checklist icon (never a step number), so that all staff detail views are visually and logically consistent.
14. As a **Dosen**, I want the `Alur dokumen` card and `Alur` table column on **Perlu Tindakan** to display `Diperiksa TU` only when the **Jenis Dokumen** actually includes a **Staff TU** step in **Tahapan Persetujuan Dokumen**, so that documents with `Lingkup Pemeriksaan` `none` or `langsung_dosen` never show a false `Diperiksa TU` step.
15. As a **Dosen**, I want the closing `Selesai` / `Selesai & Terbit` node on **Detail Dokumen** and its review modal to render a checklist icon instead of a flag icon or step number, while keeping `Diajukan` above step `1`, so that the workflow card matches the visual standard across roles.
16. As a **Mahasiswa**, **Staff TU**, or **Dosen**, I want every seeded document and template preview/download to serve real template PDF files from the templates storage directory rather than a deleted legacy `sample_template.pdf`, so that seeded transactions accurately represent real institutional templates without broken file links.
17. As a **Mahasiswa** (`Danar Mahasiswa`) or QA tester, I want seeded documents like `PGJ-2026-0232` (`Surat Rekomendasi Lomba`) and `MND-2026-0038` (`Surat Bebas Perpustakaan / Mandiri`) to match their **Jenis Dokumen**, **Rute Persetujuan Default**, and template PDF, so that demo and test scenarios reflect real business rules end-to-end.

## Implementation Decisions

- **Persistensi Langkah `Staff TU` pada **Tahapan Persetujuan Dokumen** (`DocumentWorkflow` & `Submission`):**
  - Saat `DocumentWorkflow` membuat pengajuan baru untuk **Jenis Dokumen** ber-jalur `pejabat` dengan **Lingkup Pemeriksaan** `prodi` atau `jurusan`, sistem wajib menyimpan baris langkah `staff_tu` (`step_order = 0`, `role_type = 'staff_tu'`, `role_label = 'Staff TU (Pemeriksaan Awal)'`, `action_type = 'verify'`, `status = 'pending'`) ke tabel **Tahapan Persetujuan Dokumen** bersama baris langkah **Verifikator**/**Penandatangan** (`step_order = 1, 2, ...`).
  - Apabila **Lingkup Pemeriksaan** bernilai `none`, `langsung_dosen`, atau `tanda_tangan_mandiri`, baris `staff_tu` tidak dibuat.
  - Operasi penerusan oleh **Staff TU** memperbarui baris `staff_tu` yang sudah ada (dengan dukungan idempoten) menjadi `approved` beserta catatan evaluasi dan `approver_user_id` staf yang memproses; operasi **Revisi Dokumen** atau **Penolakan Dokumen** oleh **Staff TU** memperbarui baris `staff_tu` menjadi `rejected` beserta `rejection_reason` dan `action_at`.
  - Ketika berkas perbaikan diunggah ulang oleh **Pembuat Dokumen** (`submitRevision`), langkah yang sebelumnya `rejected` (termasuk `staff_tu` bila ditolak oleh **Staff TU**, atau mengaktifkan ulang pemeriksaan **Staff TU** sesuai alur revisi yang berlaku) dikembalikan ke status pemeriksaan ulang secara konsisten dengan `current_step` dan status aktif.

- **Aturan Kanonik Penghitungan `Progres` & Status Aktif (`Document`, `StaffSubmission`, `DosenDashboard`):**
  - Total langkah `Y` pada suatu dokumen dihitung murni dari basis data:
    - Untuk dokumen ber-jalur `pejabat` atau `langsung_dosen`: `Y` = jumlah seluruh baris di **Tahapan Persetujuan Dokumen** (termasuk `staff_tu` dengan `step_order = 0` jika ada, sehingga alur `Diperiksa TU -> Kaprodi -> Kajur` bernilai `Y = 3`, dan `Diperiksa TU -> Kajur` pada `REC-LOMBA` bernilai `Y = 2`).
    - Untuk dokumen **Tanda Tangan Mandiri** (`route_type = 'tanda_tangan_mandiri'`): `Y = 1`.
  - Posisi langkah `X` (`1`-based) dihitung dari peringkat urutan langkah di **Tahapan Persetujuan Dokumen** (`ORDER BY step_order ASC`):
    - Saat status `checking_staff`: langkah aktif tunggal adalah baris `staff_tu` (`step_order = 0`), sehingga `X = 1` dan seluruh langkah pejabat (`step_order >= 1`) tetap berstatus `pending`.
    - Saat status `in_verification` atau `waiting_signature`: langkah aktif tunggal adalah baris dengan `step_order = current_step` (`step_order > 0`), sehingga `X` bernilai peringkat baris tersebut (misal `2` jika ada `staff_tu`, atau `1` jika `review_scope = 'none'` / `langsung_dosen`).
    - Saat status `revision_needed` atau `rejected`: langkah terhenti adalah baris yang berstatus `rejected` (atau jika `current_step` berada di `checking_staff`, baris `staff_tu`), sehingga `X` adalah peringkat baris tersebut; jika dokumen berstatus `withdrawn`, `X` diambil dari peringkat langkah aktif terakhir sebelum ditarik.
    - Saat status `signed`: `X = Y`.
  - Format kolom `Progres` di tabel **Mahasiswa** (`Beranda`, `Dalam Proses`, `Perlu Revisi`):
    - Status berjalan (`submitted`, `checking_staff`, `in_verification`, `waiting_signature`): `Langkah X dari Y`.
    - Status selesai (`signed`, termasuk **Tanda Tangan Mandiri**): `Selesai (Y dari Y)`.
    - Status revisi/ditolak/ditarik (`revision_needed`, `rejected`, `withdrawn`): `Berhenti di langkah X dari Y`.

- **Penghapusan Fallback Hardcoded Lintas Modul:**
  - Menghapus angka statis `dari 4` pada tampilan **Beranda** **Mahasiswa**, menghapus fallback jumlah langkah `2` pada query daftar revisi, menghapus penyisipan `approval_routes` maupun label statis `Kaprodi`/`Kajur` di antrean **Staff TU** (model, controller detail, dan partial tabel), serta menghapus penyisipan paksa `Diperiksa TU` di model **Dosen** ketika `review_scope = 'none'`.
  - Seluruh tabel `Alur` di **Staff TU** (`Antrean Dokumen`, `Pengajuan Saya`) dan **Dosen** (`Perlu Tindakan`) membaca rantai langkah langsung dari **Tahapan Persetujuan Dokumen** di basis data dengan aturan status aktif yang identik.

- **Penyeragaman Kartu `Alur dokumen` pada Halaman Detail Lintas Peran:**
  - **Mahasiswa** (`Detail Dokumen`):
    - Tidak menampilkan node `Diajukan`; langsung memulai daftar bernomor `1, 2, ...` dari langkah kerja pertama (`Diperiksa TU`, `Verifikator`/`Penandatangan`, `Dosen Tujuan`, atau `Tanda Tangan Mandiri`).
    - Untuk dokumen **Tanda Tangan Mandiri**, langkah `1` dibangun dari data dokumen (`route_type = 'tanda_tangan_mandiri'`), profil pemohon, dan tabel `signatures` (`signed_at`) di basis data dengan label `Tanda Tangan Mandiri`.
    - Node penutup `Selesai & Terbit` selalu berada di posisi akhir **tanpa angka**: menggunakan ikon *checklist* hijau saat status `signed` dan ikon *checklist* abu-abu saat masih menunggu atau terhenti.
  - **Staff TU** (`Antrean Dokumen` & `Pengajuan Saya`) dan **Dosen** (`Perlu Tindakan` & modal `Periksa alur dokumen`):
    - Mempertahankan node unnumbered `Diajukan` di baris paling atas sebelum langkah bernomor `1, 2, ...`, sesuai kesepakatan lintas peran.
    - Menyeragamkan node penutup `Selesai & Terbit` / `Selesai` agar selalu memakai ikon *checklist* (hijau saat selesai, abu-abu tanpa angka maupun ikon bendera saat menunggu), serta menyamakan status `active`/`done`/`rejected`/`pending` setiap langkah dari **Tahapan Persetujuan Dokumen**.

- **Penghapusan `sample_template.pdf` & Penyelarasan Seeder dan Test:**
  - Menghapus berkas fisik `sample_template.pdf` dari aset publik.
  - Mengganti seluruh `file_path` pada tabel `documents` dan `document_versions` di seeder dasar maupun seeder pengujian ke jalur PDF template resmi di penyimpanan template sesuai `document_type_id` masing-masing (menggantikan `sample_template.pdf` dan `sample_template_v1.pdf`).
  - Memperbarui seeder dasar agar:
    - Dokumen `PGJ-2026-0232` (`Surat Rekomendasi Lomba`, `REC-LOMBA`) memiliki baris **Tahapan Persetujuan Dokumen** yang sesuai dengan **Rute Persetujuan Default** `REC-LOMBA` (`Staff TU (Pemeriksaan Awal)` di `step_order = 0` dan `Kajur` di `step_order = 1`), sehingga konsisten di semua tabel dan halaman detail (`Langkah 1 dari 2`).
    - Seluruh dokumen transaksi `pejabat` dan `langsung_dosen` pada seeder dasar (termasuk yang berstatus `checking_staff`, `in_verification`, `waiting_signature`, `signed`, `revision_needed`, dan `rejected`) memiliki baris **Tahapan Persetujuan Dokumen** lengkap sesuai status masing-masing.
    - Dokumen transaksi **Tanda Tangan Mandiri** bertipe `SBM-01` pada seeder dasar (termasuk `MND-2026-0038`) judul dan subjeknya diselaraskan dengan template `Surat Bebas Perpustakaan / Mandiri`.
  - Memperbarui seluruh unit test dan dokumen panduan pengujian yang masih menyisipkan atau menguji jalur `sample_template.pdf` agar menggunakan berkas template resmi di penyimpanan template.

## Testing Decisions

Pengujian yang baik hanya memverifikasi **perilaku eksternal yang dapat diamati** (keluaran HTML yang dirender, status baris di basis data, transisi state machine `DocumentWorkflow`, dan ketersediaan berkas fisik) tanpa mengikatkan assertion pada detail internal helper privat atau kelas CSS tertentu.

- **Proposed Test Seams (Highest Practical Seams):**
  1. **Workflow & Database Integration Seam:** Menguji `DocumentWorkflow` (submit, forward, reject, revision, sign) terhadap basis data nyata (`signet_v2` / `signet_db`) untuk memastikan baris `staff_tu` (`step_order = 0`) tercipta sejak pengajuan untuk `review_scope` `prodi`/`jurusan`, tidak tercipta untuk `none`/`dosen`/`tanda_tangan_mandiri`, berubah status menjadi `approved`/`rejected` saat aksi staf, dan menghasilkan hitungan langkah `X` dari `Y` yang persis sama di model `Document`, `StaffSubmission`, dan `DosenDashboard`.
  2. **HTTP / Controller & Rendered View Seam:** Merender dan memeriksa output HTML pada **Beranda Mahasiswa**, **Dokumen Saya** (`Dalam Proses`, `Perlu Revisi`, `Detail Dokumen`), **Antrean Dokumen Staff TU** (daftar & detail), **Pengajuan Saya Staff TU** (daftar & detail), serta **Perlu Tindakan Dosen** (daftar & detail) guna memverifikasi:
     - Konsistensi teks `Progres` (`Langkah X dari Y`, `Selesai (Y dari Y)`, `Berhenti di langkah X dari Y`) antara **Beranda** dan tab **Dokumen Saya**.
     - Kehadiran `Diperiksa TU` sejak `checking_staff`, tidak aktifnya langkah pejabat sebelum diteruskan, tampaknya seluruh langkah pada status `signed`/`revision_needed`/`rejected`, tampaknya langkah `Tanda Tangan Mandiri` pada dokumen `MND-*`, tidak adanya `Diajukan` di detail **Mahasiswa** tetapi hadir di detail **Staff TU** & **Dosen**, serta ikon *checklist* tanpa angka pada node penutup `Selesai & Terbit` di seluruh peran.
  3. **Seeder & Physical Template Integrity Seam:** Menguji bahwa `sample_template.pdf` sudah dihapus dan tidak ada referensi tersisa di seeder maupun kode aplikasi, setiap baris dokumen & versi pada seeder dasar dan seeder pengujian menunjuk ke berkas template PDF yang benar-benar ada dan terbaca di penyimpanan template, serta seluruh dokumen `pejabat`/`langsung_dosen` di seeder memiliki **Tahapan Persetujuan Dokumen** yang konsisten dengan `document_types` dan `approval_routes`.

- **Prior Art in Codebase:**
  - `DocumentWorkflowTest`, `PhysicalFileIntegrityAndDeMockTest`, `DocumentTemplatesAndApprovalRoutesSeederTest`, `MultiDepartmentSampleTransactionsAndIntegrityTest`, `StaffQueueDynamicApprovalFlowTest`, `StaffPengajuanSayaIntegrationTest`, `MahasiswaSelfSignTest`, `TandaTanganMandiriFullIntegrationTest`, serta runner terpadu pada `bin/run-all-unit-tests.php`, `bin/test-workflow.php`, dan `bin/smoke-test.php`.
  - Sejumlah unit test lama yang saat ini memakai string `assets/docs/sample_template.pdf` sebagai fixture SQL uji (seperti pengujian cakupan antrean staf, otorisasi pratinjau, integritas berkas fisik, dan skenario Master Admin) perlu diperbarui agar menunjuk ke berkas PDF nyata di penyimpanan template.

## Out of Scope

- Mengubah struktur kolom atau skema tabel basis data baru (`schema.sql` tidak perlu menambah tabel/kolom baru selama `step_order = 0` dan `route_type` sudah tersedia).
- Menambahkan **Jenis Dokumen** baru untuk empat berkas alias generik di penyimpanan template (tetap dipertahankan sesuai generator template yang ada).
- Mengubah tata letak atau kolom tabel **Staff TU** dan **Dosen** dari format rantai *pill* `Alur` menjadi teks `Langkah X dari Y` (perbedaan format visual antarperan dipertahankan, hanya sumber data dan konsistensi statusnya yang disatukan).
- Mengubah wizard 3 langkah **Tanda Tangan Mandiri** maupun alur **Tiket Permintaan Dosen**.

## Further Notes

- **Kesesuaian dengan ADR & Glosarium:**
  - Keputusan menyimpan baris `staff_tu` (`step_order = 0`) sejak awal pengajuan dan menjadikannya sumber tunggal penghitungan langkah serta visualisasi `Alur dokumen` lintas peran selaras dengan prinsip isolasi transaksi pada [ADR-0003](docs/adr/0003-alur-persetujuan-template-dan-kustomisasi-dokumen.md) dan cakupan unit pada [ADR-0010](docs/adr/0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md).
  - **Pertimbangan ADR Baru:** Karena konvensi `step_order = 0` untuk **Staff TU** yang dibuat sejak pengajuan awal (sementara **Verifikator**/**Penandatangan** dimulai dari `step_order = 1`) dan pemeringkatan 1-based untuk `Langkah X dari Y` merupakan konvensi arsitektural yang memengaruhi banyak modul dan tidak langsung terlihat dari skema tabel saja, tim dapat mencatatnya dalam ADR baru di `docs/adr/` sebelum atau bersamaan dengan implementasi.
