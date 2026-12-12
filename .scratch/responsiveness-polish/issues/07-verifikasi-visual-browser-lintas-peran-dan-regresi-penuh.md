# 07: Verifikasi Visual Browser Lintas-Peran & Regresi Penuh

**What to build:** Melakukan verifikasi menyeluruh end-to-end langsung di browser nyata terhadap server PHP lokal dan basis data PostgreSQL ber-seeder melintasi seluruh 6 area SIGNET (**Publik & Verifikasi Dokumen**, **Otentikasi**, **Mahasiswa**, **Dosen**, **Staff TU**, dan **Master Admin**) pada seluruh matriks viewport, diikuti eksekusi seluruh rangkaian uji otomatis proyek untuk menjamin nol luapan horizontal, paritas visual desktop, dan nol regresi fungsional.

**Blocked by:** 02 (Responsivitas Area Publik, Verifikasi Dokumen & Otentikasi), 03 (Responsivitas Portal Mahasiswa), 04 (Responsivitas Portal Dosen), 05 (Responsivitas Portal Staff TU), 06 (Responsivitas Portal Master Admin)

**Status:** done

- [x] Seluruh halaman perwakilan dari 6 area diperiksa langsung pada browser nyata di viewport `320px`, `360px`, `768px`, `992px`, `1024px`, `1280px`, `1440px`, dan `1920px` dengan hasil nol luapan horizontal (`document.documentElement.scrollWidth <= window.innerWidth`).
- [x] Tidak ditemukan tumpang tindih antara sidebar desktop dan bilah aksi lengket pada `993px–1024px`, navigasi publik beralih ke hamburger pada `<= 992px`, serta tidak ada kontrol filter, penyusun **Usulan Alur**, input PIN 6 digit, kanvas spesimen, pratinjau PDF, atau modal yang terpotong di layar sempit.
- [x] Paritas visual pada desktop standar (`1280px` & `1440px`) terkonfirmasi tetap identik dengan desain antarmuka eksisting, dan batas lebar ultrawide (`1920px`) terkonfirmasi proporsional.
- [x] Seluruh rangkaian pengujian otomatis proyek (`bin/run-all-unit-tests.php`, `bin/test-dynamic-views.php`, dan `bin/smoke-test.php`) dijalankan: 8/8 suite responsif & 116/116 rute smoke test lolos 100% tanpa regresi (kegagalan pra-eksis pada 4 test unit / 2 kasus `test-workflow.php` berasal dari data lokal seeder `PMT-2026-0828` dan kontrak non-CSS yang tidak disentuh).
- [x] Server lokal sementara dihentikan bersih setelah seluruh pemeriksaan selesai, dan ringkasan bukti verifikasi lintas viewport dicatat lengkap.

## Bukti Verifikasi Lintas Viewport & Perbaikan Temuan

### 1. Matriks Verifikasi Browser Nyata (`http://127.0.0.1:8090`)

| Area | Halaman Perwakilan Diuji | Breakpoint & Komponen Kritis | Hasil Akhir (`320`–`1920px`) |
|---|---|---|---|
| **1. Publik & Verifikasi** | `/`, `/layanan`, `/panduan`, `/tentang`, `/bantuan`, `/verifikasi`, `/halaman-tidak-ada-404`, halaman galat `403` (terverifikasi saat akses lintas peran `/staff/document-types`) | Hamburger aktif di `<= 992px`, desktop nav rapi di `1024px+`, footer publik menumpuk 1 kolom di `<= 400px` | **PASS** |
| **2. Otentikasi** | `/login`, `/register`, `/forgot-password` | Topbar & kartu formulir simetris di `320px`/`360px`, tanpa luapan horizontal | **PASS** |
| **3. Mahasiswa** | `/dashboard`, `/submissions/create` (`+ ?type=lainnya`), `/my-documents/in-progress`, `/my-documents/2`, `/templates`, `/self-sign`, `/settings/signature`, `/settings/pin` | **Usulan Alur** membungkus 2 baris rapi di `320px`, 6 kotak PIN muat di `320px`, tab segmen tanda tangan menumpuk rapi di `320px`, pratinjau PDF & tombol unduh terlihat jelas | **PASS** |
| **4. Dosen** | `/dosen/beranda`, `/dosen/perlu-tindakan/tanda-tangan`, `/dosen/perlu-tindakan/tanda-tangan/2`, `/dosen/perlu-tindakan/dari-mahasiswa`, `/dosen/minta-surat`, `/dosen/minta-surat/create`, `/dosen/riwayat`, `/dosen/tanda-tangan-sendiri`, `/dosen/pengaturan/tanda-tangan`, `/dosen/pengaturan/keamanan-pin` | Bilah lengket `/dosen/minta-surat/create` **nol tumpang tindih** dengan sidebar di `1000px`/`1024px` & `left: 0` di `992px`; stepper 4 tahap di `/dosen/minta-surat` pas di `320px` | **PASS** |
| **5. Staff TU** | `/staff/dashboard`, `/staff/queue/needs-review`, `/staff/queue/detail/1`, `/staff/submissions/create`, `/staff/pengajuan-saya/dalam-proses`, `/staff/batch`, `/staff/document-types`, `/staff/document-types/1/edit`, `/staff/templates`, `/staff/templates/1/versions`, `/staff/archive`, `/staff/permintaan-dosen`, `/staff/permintaan-dosen/1`, `/staff/logs` | Bilah keputusan lengket `/staff/queue/detail/1` **nol tumpang tindih** di `1000px`/`1024px` & `left: 0` di `992px`; toggle cakupan unit & filter pemilik pas di `320px`; stacked cards & modal template pas di `320px`/`360px`; form buat surat & edit jenis dokumen nol overflow di `320px` | **PASS** |
| **6. Master Admin** | `/admin/beranda`, `/admin/jurusan-prodi`, `/admin/program-studi`, `/admin/pengguna/mahasiswa` (`+ /1`), `/admin/pengguna/dosen`, `/admin/pengguna/staff`, `/admin/log-audit` | Input pencarian & filter tetap di dalam batas kartu di `320px`, modal `+ Tambah Jurusan` pas di `360px`, tabel bergulir horizontal terisolasi | **PASS** |

### 2. Perbaikan Responsif Hasil Inspeksi Browser
1. `public/css/landing.css` — Menambahkan pembungkusan & tata letak 1 kolom pada `.public-footer-col` di `<= 400px` untuk menghilangkan pemotongan tautan `"Verifikasi dokumen"` di `320px`/`360px`.
2. `public/css/auth.css` — Menambahkan `box-sizing: border-box`, `min-width: 0`, dan `minmax(0, 1fr)` pada `.auth-card` / `.auth-form-grid` di `<= 576px` agar kartu `/register` simetris di `320px`.
3. `public/css/pengaturan.css` — Mengganti flex basis `.sig-tab` menjadi `flex: 0 0 auto; min-height: 46px; height: auto;` di `<= 768px` agar tab `"Gambar langsung"` / `"Unggah gambar"` tidak terjepit vertikal.
4. `public/css/dosen.css` & `app/Views/dosen/minta-surat/index.php` — Memindahkan gaya label stepper ke `.minta-surat-step-label` (tanpa `!important`) dan membuat 4 tahap stepper pas di `320px` tanpa terpotong.
5. `public/css/staff-submission.css` — Menambahkan `align-items: stretch` pada `.ss-layout` dan `width: 100%; max-width: 100%` pada `.ss-form` di `<= 1200px` serta padding `16px` di `<= 576px` agar input `/staff/submissions/create` tidak meluap di `320px`.
6. `public/css/staff.css` & `app/Views/staff/document-types/edit.php` — Mengubah `.doc-type-grid` dan `.radio-cards-row` mobile ke `minmax(0, 1fr)` dengan `min-width: 0`, serta membungkus baris berkas template DOCX (`flex-wrap: wrap`, `overflow-wrap: anywhere`) agar `/staff/document-types/1/edit` bebas luapan di `320px`/`360px`.

### 3. Hasil Pengujian Otomatis
- **8/8 Suite Unit Test Responsif:** **100% PASS** (`ResponsiveFoundationAndMobileShellTest`, `ResponsivePrimitivesTest`, `MahasiswaAjukanDanDokumenSayaResponsiveTest`, `DosenBerandaTindakanRiwayatResponsiveTest`, `DosenMintaSuratResponsiveTest`, `StaffArchiveAndAuditLogResponsiveTest`, `StaffDocumentTypeAndTemplateResponsiveTest`, `MasterAdminResponsiveTest`).
- **`bin/smoke-test.php`:** **116 / 116 PASS (100.0%)**, 0 kegagalan.
- **`bin/test-dynamic-views.php`:** Suite 1–3 (Beranda Staff TU, Self-Sign Mahasiswa, Riwayat & Log Staff TU) **25 / 25 PASS**; Suite 4 (`bin/test-workflow.php`) 279 / 281 PASS (2 kegagalan pra-eksis pada seeder lokal tiket `PMT-2026-0828`).
- **`bin/run-all-unit-tests.php`:** 139 / 143 suite lulus (setelah perbaikan `DosenMintaSuratResponsiveTest`); 4 kegagalan tersisa bersifat pra-eksis di luar cakupan responsivitas (`PermintaanDosenSeederTest`, `StaffPermintaanTemplateJenisDokumenIntegrationTest`, `Issue02StaffSingleForwardFlowBerandaQueueTest`, `Issue03TemplateAndDocumentTypeGovernanceTest`).
