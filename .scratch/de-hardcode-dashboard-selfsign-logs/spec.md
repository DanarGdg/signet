# Spesifikasi: Eliminasi Data Hardcoded & Integrasi Data Dinamis signet_v2 pada Halaman Beranda Staff, Tanda Tangan Mandiri Mahasiswa, dan Riwayat & Log

Status: ready-for-agent

## Problem Statement

Saat ini, tiga halaman antarmuka utama pada SIGNET masih mengandalkan data tiruan (*mock/dummy arrays*) yang di-hardcode secara statis di dalam controller atau view:
1. **Halaman Dashboard Staff TU (`/staff/dashboard`)**: File view menimpa variabel controller dengan array statis 4 kartu metrik, 3 aksi cepat, 2 banner peringatan, dan 5 baris dokumen terlama dengan nama pemohon tiruan (*Bagas Wicaksono*). Akibatnya, status antrean dokumen nyata dan permintaan dosen yang tersimpan pada basis data `signet_v2` tidak tercermin sama sekali.
2. **Halaman Tanda Tangan Sendiri Mahasiswa (`/self-sign`)**: Ketika mahasiswa belum memiliki dokumen atau baru pertama kali masuk, controller secara paksa menyuntikkan 4 dokumen tiruan (*Surat Pernyataan Kesanggupan*, dsb.) alih-alih menampilkan *empty state* yang sah. Selain itu, tanggal pembaruan spesimen tanda tangan di-hardcode statis (*"Diperbarui 3 Sep 2026"*), fallback spesimen mengarah ke tanda tangan fiktif, serta tautan unduh dokumen bertanda tangan mengarah ke PDF statis.
3. **Halaman Riwayat dan Log Staff TU (`/staff/logs`)**: Controller memuat ratusan baris data tiruan hardcoded untuk seluruh 4 tab (*Log Aktivitas*, *Log Alur*, *Dokumen Langsung ke Dosen*, dan *Pengaturan*) dengan nama aktor fiktif (*Nadia Putri*, *Kaylay*, *Rudi Hartono*). Badge header juga di-hardcode statis sebagai *"Admin Jurusan JTIK"* terlepas dari unit kerja akun staf yang sedang masuk.

Kondisi ini menyebabkan diskrepansi fungsional yang fatal: staf dan mahasiswa tidak dapat melihat data operasional yang sebenarnya, audit trail sistem tidak mencerminkan perubahan nyata, dan pengujian alur kerja end-to-end terhalang oleh data tiruan.

## Solution

Mengeliminasi 100% data hardcoded/mock array dari ketiga controller dan view terkait, lalu menghubungkannya secara penuh ke model data relasional `signet_v2`:
1. **Dashboard Staff TU Dinamis**: View beranda staf murni merender variabel yang dipasok oleh controller. Controller mengambil statistik antrean dokumen, peringatan berkas tertunda lebih dari 2 hari, jumlah permintaan dosen baru, dan 5 dokumen terlama menunggu verifikasi langsung dari tabel `documents`, `academic_units`, dan `permintaan_dosen` dengan memfilter unit kerja akademik pengguna aktif.
2. **Tanda Tangan Mandiri Mahasiswa Dinamis**: Menghapus injeksi array tiruan pada controller tanda tangan mandiri. Jika mahasiswa belum memiliki dokumen bertanda tangan mandiri, tampilkan kondisi *empty state* sesuai panduan UI. Jika sudah memiliki riwayat tanda tangan mandiri, tampilkan dokumen nyata yang terhubung ke `documents` dan riwayat pengesahan. Tanggal pembaruan spesimen tanda tangan diambil langsung dari kolom `user_signature_credentials.updated_at` milik akun mahasiswa aktif.
3. **Riwayat & Log Audit Trail Dinamis**: Menghapus fungsi data tiruan statis dari controller riwayat dan log. Keempat tab navigasi (*Log Aktivitas*, *Log Alur*, *Dokumen Langsung ke Dosen*, *Pengaturan*) dan sub-filternya disuplai melalui kueri basis data dinamis dari tabel `audit_logs` (menggunakan kolom `action`, `description`, `academic_unit_id`, `changes_json`, dan relasi `users`/`documents`), dengan dukungan pagination berbasis SQL. Badge header unit dan kategori peran staf diselaraskan secara dinamis dengan sesi staf yang aktif.

## User Stories

1. As a Staff TU, I want the dashboard metric cards to display live document counts from my academic unit, so that I can monitor the exact number of incoming documents needing review, in-process, waiting for official signatures, and new lecturer requests.
2. As a Staff TU, I want the dashboard warning banner to automatically appear only when there are documents waiting for review for more than 2 days in my academic unit, so that I am alerted to process aging submissions immediately.
3. As a Staff TU, I want the dashboard warning banner to disappear when there are no aging documents, so that the dashboard does not show false alarms.
4. As a Staff TU, I want the "Terlama Menunggu Pemeriksaan" table on the dashboard to display actual submitted documents from students in my academic unit with real submission codes, titles, applicant names, NIMs, and elapsed waiting times, so that I can prioritize urgent files.
5. As a Staff TU, I want the "Periksa" action button on each row of the dashboard table to link directly to the review/verification page of that specific document, so that I can immediately inspect and take action on the submission.
6. As a Staff TU, I want the dashboard table to show a friendly empty state when there are no documents waiting for review, so that the screen cleanly indicates zero backlog.
7. As a Staff TU, I want the greeting and unit label on the dashboard header to dynamically display my name and my assigned academic unit (prodi or jurusan), so that I know I am working within my organizational boundary.
8. As a Mahasiswa, I want the `/self-sign` landing page to show an authentic empty state when I have never signed a document myself, so that I understand no prior self-signed documents exist.
9. As a Mahasiswa, I want the `/self-sign` recent documents table to display only my real self-signed documents, so that I can access and download my actual certified files.
10. As a Mahasiswa, I want the document download link on the `/self-sign` table to download my real signed PDF file rather than a sample placeholder, so that I can use the certified document officially.
11. As a Mahasiswa, I want the verification link on each self-signed document row to open the public document verification page with my document's valid tracking number pre-filled, so that third parties can verify its authenticity.
12. As a Mahasiswa, I want the "Tanda Tangan Saya" card on `/self-sign` to display my real stored specimen image from my credentials, so that I can confirm my visual signature is ready.
13. As a Mahasiswa, I want the "Diperbarui" date on the "Tanda Tangan Saya" card to show the actual date and time I last updated my signature credentials, so that I know how fresh my security configuration is.
14. As a Mahasiswa, I want newly completed self-signed documents from the wizard flow to immediately appear in the recent history table upon completion, so that I can see the result of my action right away.
15. As a Staff TU, I want the "Log Aktivitas" tab in `/staff/logs` to load real records from the `audit_logs` database table, so that all recorded operational events accurately represent system history.
16. As a Staff TU, I want to filter the "Log Aktivitas" by categories (Pemeriksaan, Pengajuan, Nomor, Alur) based on real database audit actions, so that I can quickly pinpoint specific types of administrative tasks.
17. As a Staff TU, I want the tab counter badges on `/staff/logs` to accurately count real matching database records for each category, so that tab counts reflect factual audit volume.
18. As a Staff TU, I want the "Log Alur" tab to query document workflow customization events from the database, displaying who modified an approval route and the rationale behind the change, so that workflow alterations remain accountable.
19. As a Staff TU, I want the "Dokumen Langsung ke Dosen" tab to query documents routed directly to lecturers from my unit, displaying the targeted lecturer and status, so that I can monitor direct lecturer submissions.
20. As a Staff TU, I want the "Pengaturan" tab to query configuration changes (such as letter format updates or position reassignments) recorded in audit logs, so that administrative parameter adjustments are traceable.
21. As a Staff TU, I want the header badge on the `/staff/logs` page to display my actual administrative title and academic unit name, so that the audit interface reflects my true jurisdiction.
22. As a Staff TU, I want search and date range filters on `/staff/logs` to execute against the database, so that historical inquiries across thousands of events remain fast and accurate.
23. As a Developer, I want all mock seed data arrays in `BerandaController`, `SelfSignController`, and `ActivityLogController` removed, so that there is zero dead or confusing placeholder code in the application codebase.

## Implementation Decisions

### 1. Arsitektur Dekoupling View dan Controller
- **Aturan Pembagian Peran**: Seluruh berkas view pada `app/Views/` dilarang keras mendeklarasikan atau menimpa array data bisnis (`$stats`, `$quickActions`, `$banners`, `$oldestDocuments`, `$allSelfSigned`, dsb.). View hanya bertugas merender data yang diteruskan oleh controller.
- **Null Safety & Fallbacks**: View harus menangani koleksi kosong (`empty($records)`) dengan menampilkan blok *empty state* HTML yang elegan dan ramah pengguna, bukan menimpa data kosong dengan array fiktif.

### 2. Modul Beranda Staff TU (`BerandaController` & `DocumentModel`)
- **Query Agregasi Metrik Antrean**: Model `Document` menyediakan metode statistik terpadu yang menghitung:
  - Jumlah dokumen berstatus pemeriksaan staf (`checking_staff`) dalam lingkup unit akademik staf (untuk jurusan: mencakup seluruh prodi di bawah naungan jurusan tersebut; untuk prodi: hanya prodi bersangkutan).
  - Jumlah dokumen yang sedang menunggu tanda tangan pejabat (`waiting_signature`).
  - Jumlah dokumen dalam proses aktif (`in_verification` dan `waiting_signature`).
  - Jumlah permintaan surat dosen baru (`permintaan_dosen` berstatus `'baru'`).
  - Jumlah dokumen menumpuk yang telah menunggu lebih dari 2 hari kalender (`DATEDIFF(NOW(), created_at) >= 2` atau `TIMESTAMPDIFF(HOUR, created_at, NOW()) >= 48`).
- **Kueri Dokumen Terlama**: Mengambil 5 dokumen tertua berstatus `checking_staff`. Kolom `flow` (rantai alur persetujuan) diresolusi secara dinamis dari tabel langkah persetujuan dokumen (`document_approval_steps`) dengan menyorot langkah yang saat ini aktif (*current step*).
- **Tautan Aksi Baris Dokumen**: Tombol "Periksa" pada setiap baris dokumen terlama harus mengarah ke URL penanganan pemeriksaan spesifik `/staff/queue/verify/{document_id}` atau `/staff/queue/detail/{document_id}`.

### 3. Modul Tanda Tangan Mandiri Mahasiswa (`SelfSignController` & View)
- **Eliminasi Fallback Mock**: Menghapus blok fallback array fiktif pada saat riwayat dokumen kosong. Jika pengguna aktif belum menandatangani dokumen mandiri, controller mengirimkan array kosong sehingga view merender blok `unconfiguredRecentState` atau pesan "Belum ada dokumen yang ditandatangani".
- **Resolusi Kredensial Tanda Tangan Nyata**: Controller mengambil spesimen visual dari `user_signature_credentials.signature_image` dan tanggal pembaruan `user_signature_credentials.updated_at`.
- **Format Tanggal Pembaruan**: Tanggal pembaruan kredensial diformat ke bahasa Indonesia (contoh: `"Diperbarui 17 Nov 2026"`) dan dipasok ke view untuk menggantikan teks statis.
- **Penomoran Pelacakan Mandiri**: Penomoran dokumen tanda tangan mandiri menggunakan nomor pelacakan dokumen resmi (`MND-YYYY-XXXX` atau kode registrasi atomik yang tersimpan pada tabel `documents.submission_code`).

### 4. Modul Riwayat & Log Aktivitas (`ActivityLogController` & `AuditLogModel`)
- **Pembersihan Data Tiruan**: Menghapus fungsi `getFigmaSeedData()` dan seluruh koleksi array statis (10 log aktivitas, 5 log alur, 3 log dosen, 3 log pengaturan).
- **Kueri Tab 1 (Log Aktivitas)**: Mengambil data dari tabel `audit_logs` dengan `LEFT JOIN` ke `users`, `students`, `lecturers`, `staff`, `documents`, dan `academic_units`.
  - Filter kategori memetakan kolom `action` ke kategori:
    - `pemeriksaan`: aksi verifikasi staf, persetujuan pejabat, penolakan, atau inspeksi berkas.
    - `pengajuan`: pengajuan berkas baru, pengajuan massal, atau tanda tangan mandiri.
    - `nomor`: alokasi atau penerbitan nomor surat resmi.
    - `alur`: penyesuaian rute persetujuan dokumen.
- **Kueri Tab 2 (Log Alur)**: Mengambil peristiwa manipulasi alur persetujuan dokumen dari `audit_logs` di mana `action IN ('customize_approval_route', 'update_flow', 'workflow_change')`. Kolom `changes_json` diparsing untuk menyajikan komparasi sebelum (*flow_before*) dan sesudah (*flow_after*).
- **Kueri Tab 3 (Dokumen Langsung ke Dosen)**: Mengambil jejak pengajuan dokumen dengan rute langsung ke dosen (`route_type = 'langsung_dosen'`) atau tiket permintaan dinas dosen (`permintaan_dosen`), menampilkan nama dosen tujuan dan status dokumen saat ini.
- **Kueri Tab 4 (Pengaturan)**: Mengambil peristiwa modifikasi master data dan konfigurasi sistem (perubahan format nomor surat unit, pembaruan template, suksesi jabatan master admin) dari `audit_logs` di mana `changes_json IS NOT NULL` atau `action LIKE 'master_admin.%'`.
- **Identitas Staf Dinamis**: Header halaman riwayat dan log menampilkan nama unit akademik dan kategori layanan staf yang tersimpan pada sesi pengguna (misal: "Admin Prodi Teknik Informatika" atau "Admin Jurusan JTIK"), bukan teks statis.
- **Pagination Berbasis Basis Data**: Menghitung total baris dengan kueri `COUNT(*)` terfilter di SQL, serta membatasi pengambilan baris dengan klausa `LIMIT` dan `OFFSET` agar memori aplikasi tetap efisien.

## Testing Decisions

### Karakteristik Pengujian yang Berkualitas
- Pengujian hanya menguji perilaku eksternal (HTTP status code, konten HTML respons, struktur data JSON, dan mutasi basis data), tanpa mengikat pengujian pada detail implementasi internal method private.
- Pengujian memverifikasi bahwa halaman web merender data nyata dari basis data `signet_v2` dan tidak mengandung teks tiruan hardcoded seperti *"Bagas Wicaksono"*, *"Diperbarui 3 Sep 2026"*, atau *"Kaylay"*.

### Cakupan Modul yang Diuji
1. **Beranda Staff TU Integration Test**:
   - Memastikan endpoint `GET /staff/dashboard` mengembalikan HTTP 200 dengan akun staf aktif.
   - Memastikan nama pengguna dan unit kerja yang tampil sesuai dengan profil staf login.
   - Memverifikasi angka metrik antrean sesuai dengan hitungan `COUNT` aktual di tabel `documents`.
   - Memverifikasi baris dokumen terlama memuat kode pengajuan dan nama mahasiswa nyata yang ada di basis data.
2. **Tanda Tangan Mandiri Mahasiswa Integration Test**:
   - Memastikan endpoint `GET /self-sign` mengembalikan HTTP 200 dengan akun mahasiswa aktif.
   - Memastikan tidak ada data mock dummy saat database mahasiswa bersih dari dokumen mandiri (*empty state* tampil).
   - Memastikan saat ada dokumen mandiri (misal dokumen 11 dari data seed), baris dokumen tersebut tampil dengan nomor dokumen dan tautan unduh yang valid.
   - Memastikan spesimen tanda tangan dan tanggal pembaruan berasal dari `user_signature_credentials`.
3. **Riwayat dan Log Staff TU Integration Test**:
   - Memastikan endpoint `GET /staff/logs` untuk semua tab (`?tab=aktivitas`, `?tab=alur`, `?tab=dosen`, `?tab=pengaturan`) mengembalikan HTTP 200.
   - Memverifikasi bahwa data log yang ditampilkan berasal dari tabel `audit_logs`.
   - Memastikan filter pencarian (`?q=...`) dan filter kategori mengembalikan subset data yang tepat dari basis data.
   - Memastikan tidak ada jejak nama fiktif (*Nadia Putri*, *Kaylay*) kecuali jika nama tersebut benar-benar ada di database.

### Prior Art
- `bin/test-workflow.php`: Pengujian berbasis CLI untuk alur state machine dan layanan nomor surat.
- `bin/smoke-test.php`: Pengujian penelusuran HTTP seluruh endpoint GET dengan simulasi sesi login per peran.

## Out of Scope

1. **Perubahan Desain Visual / Layout CSS**: Struktur tata letak, kelas CSS, palet warna, tipografi, dan ikonografi Figma yang sudah ada dipertahankan 100%. Hanya sumber data konten teks dan baris tabel yang diubah dari statis menjadi dinamis.
2. **Pembuatan Rute Baru**: Tidak ada penambahan rute URL baru; seluruh perbaikan dilakukan pada rute yang sudah terdaftar (`/staff/dashboard`, `/self-sign`, `/staff/logs`).
3. **Modifikasi Skema Tabel**: Tidak ada perubahan DDL pada skema basis data `signet_v2` karena tabel `documents`, `audit_logs`, `permintaan_dosen`, `user_signature_credentials`, dan `document_approval_steps` sudah lengkap dan mendukung kebutuhan kueri ini.

## Further Notes

- Kueri dokumen antrean staf harus memperhatikan hierarki unit akademik (ADR 0001 dan skema v2): jika staf bertugas di Jurusan (unit type `jurusan`), staf berhak melihat seluruh antrean di bawah prodi-prodi jurusan tersebut. Jika staf bertugas di Prodi (unit type `prodi`), staf hanya melihat antrean prodinya sendiri.
- Pembersihan ini akan menyelesaikan *technical debt* berupa duplikasi data tiruan dan memulihkan integritas data aplikasi sebelum peluncuran resmi.
