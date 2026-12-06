# Spec: Pembenahan Kualitas, Konsistensi UI, dan Edge Case Role Staff TU — Gelombang 2 (Medium & Low)

Status: ready-for-agent

## Problem Statement

Audit menyeluruh terhadap seluruh 11 menu dan komponen global role **Staff TU** menemukan sejumlah isu berstatus **Medium** dan **Low** yang menurunkan akurasi data, konsistensi terminologi **GLOSSARY**, kehandalan paginasi/filter, keamanan klien, dan kerapian antarmuka (dapat dikerjakan mandiri tanpa menunggu penyelesaian Gelombang 1):

1. **Inkonsistensi CSS Global, Alert, Script Layout, & Terminologi GLOSSARY:**
   - Pesan flash bertipe `error` menghasilkan class `.alert-error` yang belum terdefinisi di stylesheet sehingga pesan error tampil polos tanpa warna/border peringatan.
   - Layout **Staff TU** tidak merender daftar `$scripts` halaman, sementara `activity-logs.css` dimuat secara global sehingga menimpa styling tabel di menu **Antrean Dokumen**, **Pengajuan Saya**, dan **Buku Besar Arsip**; helper sidebar mobile juga terduplikasi dan `showLoading()` menyisipkan HTML mentah.
   - Berbagai view dan model masih mencetak duplikasi prefiks unit (*"Jurusan Jurusan ..."*, *"Prodi Jurusan ..."*), duplikasi nama unit pada jabatan, typo *"Pengajuan Masal"* alih-alih *"Pengajuan Massal"*, serta istilah yang tidak selaras dengan **GLOSSARY** (*No. Pengajuan*, *Checklist verifikasi*, label `NIM` untuk **Dosen**).

2. **Keterbatasan Beranda & Antrean Dokumen:**
   - Pada **Beranda**, tautan cepat pengajuan massal salah mengarah ke pengajuan tunggal, tautan dokumen terlama tetap mengurutkan dari terbaru, sapaan memakai fallback hardcoded `'Aulia'`, dan sel alur kosong tidak menampilkan `-`.
   - Pada **Antrean Dokumen**, paginasi masih bersifat stub (`disabled` tanpa `LIMIT`/`OFFSET`), kontrol aksi massal tidak memiliki UI dan melaporkan sukses walau 0 item diproses, handle seret langkah palsu, pemilih versi berkas tidak memperbarui tautan Buka/Unduh maupun parameter `?v=`, aksi unggah perbaikan kurang ketat (tanpa MIME/magic bytes/size > 0), API antrean belum menormalisasi whitelist `tab`, sejumlah class badge status hilang, langkah aktif `staff_tu` tidak disorot, atribut `style` ganda merusak tombol geser langkah, modal tolak menimpa catatan revisi dari pejabat dan belum menyediakan opsi **Penolakan Permanen** (`rejected`), serta duplikasi helper escape dan masalah encoding URL di skrip antrean.

3. **Kekurangan pada Ajukan Dokumen, Pengajuan Saya, & Pengajuan Massal:**
   - Pada **Ajukan Dokumen**, pemindai penanda PDF di sisi klien bersifat fiktif, tag penanda jabatan tidak dinormalisasi ke format baku, pengajuan `unit_internal` oleh **Staff TU Program Studi** memakai unit prodi alih-alih jurusan induk, badge lampiran/ukuran berkas bersifat stale/hardcoded, aksesibilitas grup radio & `maxlength` belum selaras, dan kegagalan simpan menyisakan file yatim serta log audit ganda.
   - Pada **Pengajuan Saya**, toolbar zoom PDF detail mati, nama class tombol outline salah sehingga tombol mobile kehilangan gaya, chip *Ditandatangani* tidak pernah muncul, `.flow-chain` meluber di kartu revisi, deteksi badge pengajuan massal menghasilkan *false positive* pada judul yang memuat em-dash, status `draft`/`waiting_signature` salah terpetakan di tab *Dalam Proses*, tautan **Verifikasi** belum menyertakan `?code=`, `strtotime('')` berisiko memicu `TypeError` fatal di `strict_types=1`, serta bulan tampil berbahasa Inggris dan kurung `()` muncul saat NIM kosong.
   - Pada **Pengajuan Massal**, galat XHR gagal menyegarkan ulang tabel/ringkasan, payload melebihi `post_max_size` memunculkan error CSRF palsu, berkas tidak valid tetap dapat dikirim lewat tombol pilih pemohon, controller belum mengecek ulang `is_active`/`role` di basis data, alur tanpa langkah penandatangan dan duplikasi NIM/berkas dalam satu batch belum ditolak, kontainer tabel memotong kolom pada layar laptop standar, tombol `Up`/`Down` dan banner invalid pecah secara visual, dropdown pejabat langkah 1 belum menampilkan nama unit, refresh pada halaman hasil menghilangkan data sesi, dan rollback meninggalkan direktori kosong.

4. **Kekurangan Filter, Lokalisasi, & Edge Case pada Arsip, Permintaan Dosen, Template, Jenis Dokumen, Log, & Verifikasi:**
   - **Buku Besar Arsip** masih menyertakan dokumen non-TU di view basis data dengan fallback nama staf/penandatangan palsu, men-hardcode tahun `2026` tanpa validasi `?year=`, memiliki metrik kartu bulan ini yang tidak selaras dengan filter tanggal, belum menampilkan semester pada *Kelas & SMT*, rentan *JS string injection* di tombol salin, memiliki *race condition* & tombol `Escape` yang tidak menutup drawer, memakai tanggal Inggris dengan label `WIB` tanpa jam, melabeli `Ditarik` sebagai `Dibatalkan`, serta tidak memberi pesan bila akun belum terhubung ke unit.
   - **Tiket Permintaan Dosen** belum mempertahankan filter `doc_type` antar tab, membatasi opsi jenis dokumen dan men-hardcode `"Ditujukan ke: Admin Prodi"`, memiliki paginasi statis, men-hardcode hitung mundur dan timestamp stepper, melabeli penolakan TU seolah dibatalkan dosen, melabeli lampiran non-PDF sebagai `XLSX`, menggandakan breadcrumb, tidak meng-escape label badge, dan rawan `SQLSTATE[22003]` pada ID besar.
   - **Template Surat** dan **Jenis Dokumen** masih memiliki file yatim, teks placeholder/footer salah konteks, fallback versi palsu `v2.1` saat belum ada template, input kategori tidak tersimpan/sinkron, potensi DOM XSS pada nama file/label role, CSS `.staff-card-wrapper` & `.badge-timeline-ttd` yang hilang, `fetch` tanpa `base_url`, rute upload versi ganda, serta risiko overflow ID 32-bit.
   - **Riwayat & Log** menghitung badge tanpa filter `periode`, mencampur log non-alur ke tab *Log Alur*, gagal menampilkan nama jenis dokumen di *Alur Default*, menghilangkan filter `pelaku` pada subtab alur, salah memetakan peran `staff_tu` dan status tab `dosen`, memakai `colspan` tabel yang salah, serta memiliki ellipsis paginasi dan media query mobile modal yang cacat.
   - **Verifikasi Dokumen** belum menangani status `withdrawn`, tombol *Coba Lagi* mati di tab unggah, langkah `rejected` tampil `"Menunggu"`, validasi unggah gagal me-reset tab ke kode, alias `/verifikasi` tidak menyorot sidebar, dan padding nama file terlalu sempit di layar mobile.

## Solution

Menuntaskan seluruh temuan **Medium** dan **Low** secara mandiri dari basis kode saat ini sesuai [GLOSSARY.md](../../GLOSSARY.md) dan seluruh ADR terkait, dirancang agar dapat dikerjakan dan diuji tanpa menunggu **Gelombang 1** selesai maupun digabung secara bersih saat kedua gelombang diintegrasikan:

1. **Standardisasi CSS Global, Script Layout, & Terminologi GLOSSARY:**
   - Menyelaraskan styling alert error, mendukung daftar `$scripts` di layout Staff TU, mengisolasi stylesheet log aktivitas agar tidak bocor ke tabel halaman lain, membersihkan duplikasi helper JS global, menghilangkan prefiks/label ganda (*"Jurusan Jurusan"* / jabatan ganda), membakukan ejaan *"Pengajuan Massal"*, dan menyeragamkan istilah **Kode Pengajuan**, **Kriteria Kelayakan Berkas Awal**, serta label `NIP`/`NIM` dinamis.

2. **Pembenahan Fungsional & UI per Kelompok Menu:**
   - **Beranda & Antrean Dokumen:** Menautkan pengajuan massal & pengurutan dokumen terlama, mengaktifkan paginasi nyata di Antrean, menyinkronkan pemilih versi berkas, memperketat validasi MIME/magic bytes/whitelist tab, melengkapi CSS status & interaksi modal tolak permanen vs revisi, serta membersihkan helper JS.
   - **Ajukan Dokumen, Pengajuan Saya, & Pengajuan Massal:** Menghadirkan pemindaian penanda PDF nyata, penyelarasan unit `unit_internal`, perlindungan `strtotime()` di mode ketat, perbaikan zoom/CSS/flow-chain/deteksi massal/lokalisasi tanggal di **Pengajuan Saya**, serta pembenahan upload XHR, validasi duplikasi/minimal penandatangan, responsivitas tabel, dan preservasi hasil pada **Pengajuan Massal**.
   - **Buku Besar Arsip & Permintaan Dosen:** Menyelaraskan sumber data dan fallback autentik arsip, dropdown tahun dinamis, konsistensi metrik bulan ini, info semester, keamanan salin/interaksi drawer, serta filter dinamis, paginasi nyata, timestamp asli, dan pengamanan ID 32-bit pada **Permintaan Dosen**.
   - **Template Surat, Jenis Dokumen, Riwayat & Log, & Verifikasi Dokumen:** Menghapus data/fallback palsu dan file yatim, menyinkronkan penyimpanan kategori & filter, menutup DOM XSS, menyelaraskan hitungan/pemetaan/colspan/paginasi/responsivitas **Riwayat & Log**, serta menyempurnakan alur dan responsivitas **Verifikasi Dokumen**.

## User Stories

1. As a **Staff TU**, I want error flash alerts, page-specific scripts, and activity log styles to stay isolated and styled cleanly without breaking tables on other pages, so that visual hierarchy and feedback remain consistent across every menu.
2. As a **Staff TU**, I want unit names, structural position labels, and domain terms (**Kode Pengajuan**, **Kriteria Kelayakan Berkas Awal**, **Pengajuan Massal**, and `NIP`/`NIM`) to appear accurately without duplicate *"Jurusan Jurusan"* prefixes or typos, so that every screen reads professionally and matches institution terminology.
3. As a **Staff TU** on **Beranda** and **Antrean Dokumen**, I want quick links to open **Pengajuan Massal** and oldest-first queue sorting, real database pagination, working document version downloads (`?v=`), strict PDF validation, complete status badge styling, permanent rejection option when appropriate, and clean JS escaping, so that large queues and multi-version reviews work reliably.
4. As a **Staff TU** using **Ajukan Dokumen**, **Pengajuan Saya**, and **Pengajuan Massal**, I want real PDF marker scanning, accurate `unit_internal` numbering scope, working detail PDF zoom and mobile buttons, non-overflowing revision flow chains, accurate mass badges, guarded date formatting without `TypeError`, Indonesian dates, proper `post_max_size` and duplicate-batch safeguards, and readable wide batch tables on laptop screens, so that submission workflows never fail on edge cases.
5. As a **Staff TU** browsing **Buku Besar Arsip** and **Tiket Permintaan Dosen**, I want authentic signer/checker metadata without hardcoded fallbacks, dynamic year and document-type filters, synchronized monthly stats, visible student semester info, keyboard-accessible (`Escape`) and race-free drawers, real pagination, real timestamps and countdowns, accurate rejection headings, and safe handling of oversized numeric route IDs, so that records and histories can be trusted.
6. As a **Staff TU** or **Staff TU Jurusan** managing **Template Surat**, **Jenis Dokumen**, **Riwayat & Log**, and **Verifikasi Dokumen**, I want persisted document categories, no fake `v2.1` versions, clean DOM escaping, synchronized log period counts and role/status labels, responsive mobile modals and verification filename displays, and accurate `withdrawn`/upload-retry handling on verification, so that edge cases and mobile viewports behave cleanly across the portal.

## Implementation Decisions

- **Independensi Lintas Gelombang & Keamanan Integrasi Paralel:**
  - Setiap perubahan pada Gelombang 2 bersifat mandiri (*self-contained*), dapat diuji dan lulus langsung pada branch saat ini tanpa mengasumsikan perubahan Gelombang 1 sudah terpasang, serta tidak menyentuh logika keamanan/isolasi/guard Critical & High yang dimiliki oleh Gelombang 1 (perubahan dibatasi pada perilaku Medium/Low, isolasi CSS, paginasi, lokalisasi, validasi tambahan, dan pembersihan *dead code* sehingga penggabungan kedua gelombang bersifat deterministik dan minim konflik).
- **Isolasi Gaya & Konsistensi Kosakata Lintas Halaman:**
  - Gaya `.alert-error` ditambahkan (atau seluruh pemanggilan diselaraskan ke `danger`), layout **Staff TU** memuat `$scripts` opsional secara konsisten dengan layout peran lain, aturan tabel pada stylesheet log aktivitas di-scope khusus kontainer halaman log agar tidak menimpa tabel antrean/pengajuan/arsip, dan pembantu pembentukan label unit mencegah penggabungan prefiks berulang.
- **Paginasi Nyata, Lokalisasi Tanggal, & Perlindungan Tipe Ketat:**
  - Daftar **Antrean Dokumen** dan **Tiket Permintaan Dosen** menggunakan kueri terpaginasi (`LIMIT`/`OFFSET`) dengan parameter query terpreservasi; seluruh pemformatan tanggal pada modul Staff TU memakai pembantu bahasa Indonesia yang aman terhadap nilai kosong/NULL (`strict_types=1`).
- **Validasi Input, Ketahanan Parameter Rute, & Keamanan Klien:**
  - Parameter rute numerik divalidasi agar berada dalam batas integer 32-bit PostgreSQL sebelum kueri; pencarian `ILIKE` meng-escape karakter wildcard secara konsisten; seluruh atribut `onclick` atau penyisipan DOM menggantikan concatenasi string mentah dengan `data-*` attribute + event listener atau fungsi escape yang seragam; dan pemindaian penanda PDF pada pengajuan Staff TU memanfaatkan pembantu pemindai PDF nyata yang sudah tersedia.

## Testing Decisions

- **Pengujian yang Baik:** Menguji perilaku teramati (hasil paginasi, filter terkombinasi, validasi ukuran/duplikasi/ID batas 32-bit, pemformatan teks & tanggal, struktur DOM/CSS responsif, serta nol data uji yatim di PostgreSQL).
- **Tiga Seam Pengujian:**
  1. **Seam Controller & Model terhadap PostgreSQL Nyata** (prior art: `StaffQueueTest`, `StaffActivityLogTest`, `StaffArchiveAndBatchResultTest`, `StaffArchiveAndAuditLogResponsiveTest`) — memverifikasi paginasi nyata, filter sinkron, penolakan ID > INT32 tanpa HTTP 500, kategori tersimpan, validasi duplikasi batch, dan cakupan log/arsip.
  2. **Seam Service & Helper** — memverifikasi pemindaian penanda PDF nyata, pembersihan berkas/direktori yatim saat gagal simpan/rollback, escape wildcard, serta proteksi `strtotime()` pada nilai NULL.
  3. **Seam View Render, CSS Responsif, & Verifikasi Visual Browser** (prior art: `StaffDocumentTypeAndTemplateResponsiveTest`, `StaffArchiveAndAuditLogResponsiveTest`) — memverifikasi penghapusan seluruh teks/fallback dummy, konsistensi **GLOSSARY**, isolasi CSS antar halaman, tata letak desktop 1280px/1440px dan mobile 375px/576px di browser pada Tiket 06.

## Out of Scope

- Seluruh temuan **Critical** dan **High** (ditangani terlebih dahulu di `.scratch/staff-tu-audit-gelombang-1-critical-high/`).
- Fitur baru pengaturan profil/kata sandi **Staff TU** serta alur **`menunggu_info`** pada **Tiket Permintaan Dosen**.

## Further Notes

- **Eksekusi Paralel & Mandiri:** Gelombang 2 **tidak diblokir oleh Gelombang 1** (*unblocked*) dan dapat dieksekusi segera secara mandiri maupun paralel pada branch/worktree terpisah.
- **Catatan Penggabungan:** Apabila Gelombang 1 dan Gelombang 2 dikerjakan pada branch paralel, modul bersama yang disentuh kedua gelombang (**Antrean Dokumen**, **Ajukan Dokumen**, **Pengajuan Saya**, **Pengajuan Massal**, **Buku Besar Arsip**, **Permintaan Dosen**, **Template Surat**, **Jenis Dokumen**, **Riwayat & Log**, dan **Verifikasi Dokumen**) perlu menjalani *standard git merge* serta satu putaran uji regresi gabungan setelah keduanya digabungkan.
