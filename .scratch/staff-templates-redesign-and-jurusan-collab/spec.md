# Perampingan Antarmuka `/staff/templates` dan Kolaborasi Pengelolaan Template Dokumen Tingkat Jurusan

Status: ready-for-agent

## Problem Statement

Halaman katalog dan pengelolaan **Template Dokumen** bagi **Staff TU** (`/staff/templates`) saat ini memiliki tiga masalah utama yang mengganggu penggunaan sehari-hari maupun kejelasan tata kelola:

1. **Kolom `TEMPLATE` terlalu padat dan sulit dipindai**: satu sel menumpuk ikon, judul template, badge kategori, nama berkas `.docx` mentah, dan badge hijau `Preview PDF` yang redundan. Karena terdesak lebar kolom aksi, judul dan nama berkas terpotong menjadi banyak baris.
2. **Kolom `AKSI` terlalu penuh (hingga 6 tombol berjejer)**: tombol `Preview`, `Unduh`, `Edit`, `Unggah Versi Baru`, `Riwayat Versi`, dan `Hapus` berjejer horizontal dalam satu baris, memakan hampir separuh lebar tabel, sehingga aksi harian (`Unduh` / `Preview`) bersaing visual dengan aksi administratif yang jarang dipakai.
3. **Kewenangan dan kejelasan kepemilikan template tingkat jurusan membingungkan bagi Staff TU Program Studi**:
   - **Staff TU Program Studi** tidak dapat menyunting maupun memperbarui versi **Template Dokumen** bersama milik **Unit Akademik** jurusan induk (hanya bisa mengelola template milik program studinya sendiri), padahal di operasional jurusan keduanya bekerja kolaboratif memelihara format surat bersama.
   - Tabel tidak menampilkan indikator cakupan unit pemilik (*Prodi* vs *Jurusan* vs *Global*), dan data awal template tingkat jurusan masih tercatat diunggah oleh akun Admin Prodi TI, sehingga tampilan terlihat tidak konsisten seperti cacat sistem.
   - Selain itu, **Template Dokumen** yang dinonaktifkan (`is_active = 0`) melalui modal Edit Info langsung menghilang dari tabel `/staff/templates` karena filter daftar hanya mengambil baris aktif, sehingga tidak dapat diaktifkan kembali lewat antarmuka.

## Solution

Memperbarui tata kelola otorisasi **Template Dokumen** (sesuai ADR-0024) sekaligus merampingkan antarmuka `/staff/templates` agar fokus, lega, dan transparan:

1. **Kolaborasi Terkendali untuk Template Dokumen Tingkat Jurusan**:
   - **Staff TU Program Studi** diberi hak menyunting metadata (**Edit Info**), mengunggah versi berkas baru (**Unggah Versi Baru**), dan mengaktifkan ulang versi (*rollback*) pada **Template Dokumen** bersama milik jurusan induknya secara langsung, dengan jejak riwayat versi *append-only*, **Log Audit**, dan **Notifikasi** ke rekan **Staff TU** se-jurusan.
   - Aksi destruktif pada template tingkat jurusan (**Hapus** dan perubahan status **Aktif/Nonaktif**) serta pembuatan template baru tingkat jurusan tetap menjadi wewenang eksklusif **Staff TU Jurusan**.
   - Pilihan **Jenis Dokumen** saat menyunting template tingkat jurusan dikunci agar tetap berada dalam cakupan jurusan terkait atau global (tidak dapat dipindahkan ke jenis khusus satu program studi), sementara **Staff TU Keuangan** (ADR-0018) dan **Template Dokumen** global milik **Master Admin** tetap *read-only*.
2. **Tabel `/staff/templates` yang Ringkas dan Informatif**:
   - Kolom `TEMPLATE` dirampingkan menjadi hanya **Judul Template**, **Badge Kategori**, **Badge Cakupan Unit** (mis. `Prodi ...`, `Jurusan ...`, atau `Global`), serta badge `Nonaktif` bila berstatus nonaktif — menghilangkan nama berkas `.docx` mentah (tetap tersedia di halaman Riwayat Versi) dan badge `Preview PDF` yang redundan.
   - Kolom `AKSI` diringkas menjadi **`Unduh`** (tombol utama), tombol ikon **`Preview`** (ikon mata), dan menu dropdown **`⋮`** yang memuat *Riwayat Versi* serta aksi pengelolaan (*Unggah Versi Baru*, *Edit Info*, *Hapus*) sesuai hak akses pengguna pada baris tersebut.
   - Kolom `VERSI`, `PENANDA`, dan `DIPERBARUI` tetap dipertahankan terpisah dan kini tampil proporsional.
3. **Visibilitas Template Nonaktif & Konsistensi Data Awal**:
   - Daftar `/staff/templates` menampilkan template aktif maupun nonaktif (dengan badge `Nonaktif`) agar **Staff TU** berwenang dapat mengaktifkannya kembali, sementara katalog **Mahasiswa** dan formulir pengajuan tetap hanya menampilkan template aktif.
   - Data awal (*seed*) template tingkat jurusan diselaraskan agar pengunggah awalnya tercatat atas nama **Staff TU Jurusan**.

## User Stories

1. Sebagai **Staff TU Program Studi**, saya ingin dapat menyunting metadata (*Edit Info*) **Template Dokumen** milik **Unit Akademik** jurusan induk secara langsung, agar perbaikan nama, kategori, keterangan penggunaan, atau pratinjau PDF surat bersama jurusan tidak terhambat menunggu akun jurusan.
2. Sebagai **Staff TU Program Studi**, saya ingin dapat mengunggah versi baru (**Unggah Versi Baru**) untuk **Template Dokumen** milik jurusan induk, agar pembaruan berkas `.docx`/`.pdf` surat bersama segera tersedia bagi seluruh program studi se-jurusan dengan riwayat versi yang rapi.
3. Sebagai **Staff TU Program Studi**, saya ingin dapat mengaktifkan kembali versi lama (*rollback*) di halaman Riwayat Versi pada **Template Dokumen** milik jurusan induk, agar kesalahan pembaruan berkas dapat segera dipulihkan.
4. Sebagai **Staff TU Program Studi**, saya ingin tetap memiliki hak kelola penuh (termasuk *Edit Info*, *Unggah Versi Baru*, *Aktifkan Versi*, ubah status *Aktif/Nonaktif*, dan *Hapus*) atas **Template Dokumen** milik program studi saya sendiri, agar administrasi surat khusus prodi berjalan mandiri.
5. Sebagai **Staff TU Program Studi**, saya ingin dicegah menghapus atau mengubah status *Aktif/Nonaktif* pada **Template Dokumen** tingkat jurusan baik di antarmuka maupun di server, agar saya tidak secara tidak sengaja menghilangkan template bersama dari katalog program studi saudara.
6. Sebagai **Staff TU Program Studi**, saya ingin pilihan **Jenis Dokumen** saat menyunting template tingkat jurusan hanya menampilkan jenis berlingkup jurusan terkait atau global, agar template jurusan tidak mungkin salah dipindahkan ke jenis dokumen khusus satu prodi saja.
7. Sebagai **Staff TU Program Studi**, saya ingin template baru yang saya buat lewat tombol **+ Tambah Template** tetap otomatis tercatat milik **Unit Akademik** program studi saya sendiri, agar batas kepemilikan template baru tetap jelas.
8. Sebagai **Staff TU Program Studi**, saya ingin tetap tidak dapat melihat maupun memodifikasi **Template Dokumen** milik program studi saudara maupun jurusan lain, agar isolasi antar-unit tetap terjaga.
9. Sebagai **Staff TU Jurusan**, saya ingin tetap memiliki hak kelola penuh (*Edit Info*, *Unggah Versi Baru*, *Aktifkan Versi*, ubah status *Aktif/Nonaktif*, dan *Hapus*) atas seluruh **Template Dokumen** milik jurusan sendiri maupun seluruh program studi di bawah jurusan saya, agar pengawasan dan pemeliharaan format surat jurusan tetap utuh.
10. Sebagai **Staff TU Jurusan**, saya ingin menerima **Notifikasi** ketika **Staff TU Program Studi** memperbarui versi **Template Dokumen** tingkat jurusan dengan opsi pemberitahuan aktif, agar saya selalu mengetahui perubahan pada template bersama jurusan.
11. Sebagai **Staff TU Program Studi** di prodi saudara dalam jurusan yang sama, saya ingin menerima **Notifikasi** ketika rekan **Staff TU Program Studi** lain memperbarui versi **Template Dokumen** tingkat jurusan, agar saya mengetahui format surat terbaru yang berlaku.
12. Sebagai **Staff TU Jurusan** maupun **Staff TU Program Studi**, saya ingin setiap aksi *Edit Info*, *Unggah Versi Baru*, *Aktifkan Versi*, dan *Hapus* pada template jurusan maupun prodi tercatat jelas di **Log Audit** beserta identitas pelakunya, agar seluruh perubahan kolaboratif dapat diaudit.
13. Sebagai **Staff TU Keuangan**, saya ingin tetap hanya memiliki akses lihat, pratinjau, unduh, dan melihat Riwayat Versi (tanpa tombol tambah, edit, unggah versi baru, aktivasi versi, atau hapus, serta ditolak `403` pada seluruh endpoint mutasi), agar batas peran sesuai ADR-0018 tetap terjaga.
14. Sebagai **Staff TU** (baik Jurusan maupun Program Studi), saya ingin **Template Dokumen** global milik **Master Admin** (`academic_unit_id IS NULL`) tetap bersifat *read-only* bagi saya (hanya pratinjau, unduh, dan lihat Riwayat Versi), agar standar template tingkat institusi tidak berubah sepihak.
15. Sebagai **Staff TU**, saya ingin kolom `TEMPLATE` pada `/staff/templates` hanya menampilkan judul template, badge kategori, badge cakupan unit pemilik, dan badge `Nonaktif` (bila nonaktif) tanpa nama file `.docx` mentah maupun badge `Preview PDF`, agar daftar template bersih dan mudah dipindai dalam satu pandangan.
16. Sebagai **Staff TU**, saya ingin melihat badge cakupan unit (mis. nama Prodi, nama Jurusan, atau `Global`) pada setiap baris template, agar saya langsung tahu template mana milik prodi sendiri, mana milik bersama jurusan, dan mana milik global.
17. Sebagai **Staff TU**, saya ingin tetap dapat melihat nama berkas `.docx` lengkap beserta ukuran KB-nya saat membuka halaman Riwayat Versi, agar detail teknis berkas tidak hilang meski disingkirkan dari tabel utama.
18. Sebagai **Staff TU**, saya ingin kolom `AKSI` pada tabel `/staff/templates` hanya menampilkan tombol **`Unduh`**, tombol ikon **`Preview`** (bila pratinjau inline tersedia), dan menu dropdown **`⋮`**, agar kolom aksi ringkas dan kolom `TEMPLATE` memiliki ruang lebar yang nyaman.
19. Sebagai **Staff TU**, saya ingin menu dropdown **`⋮`** pada setiap baris menampilkan *Riwayat Versi* dan secara dinamis hanya menampilkan *Unggah Versi Baru*, *Edit Info*, serta *Hapus* sesuai hak akses saya atas template tersebut, agar tidak ada tombol yang tidak berfungsi atau menyesatkan.
20. Sebagai **Staff TU**, saya ingin menu dropdown **`⋮`** tertutup otomatis ketika saya mengklik di luar menu, menekan tombol `Escape`, atau membuka menu dropdown baris lain, agar interaksi tabel tetap rapi dan tidak tumpang tindih.
21. Sebagai **Staff TU**, saya ingin kolom `VERSI`, `PENANDA`, dan `DIPERBARUI` tetap ditampilkan terpisah pada tabel `/staff/templates`, agar saya tetap bisa memantau nomor versi aktif, jumlah **Penanda Sistem**, tanggal pembaruan, dan pengunggah terakhir secara cepat.
22. Sebagai **Staff TU Jurusan** (atau **Staff TU Program Studi** untuk template prodinya sendiri), saya ingin **Template Dokumen** yang saya nonaktifkan (`is_active = 0`) tetap tampil pada tabel `/staff/templates` dengan badge `Nonaktif` serta dapat dibuka ulang melalui *Edit Info*, *Riwayat Versi*, atau *Hapus*, agar saya dapat mengaktifkannya kembali kapan saja tanpa intervensi database.
23. Sebagai **Mahasiswa**, saya ingin **Template Dokumen** yang berstatus `Nonaktif` tetap tersembunyi dari katalog template dan formulir pengajuan saya, agar saya tidak mengajukan surat menggunakan format yang sedang ditarik sementara.
24. Sebagai **Staff TU**, saya ingin melihat pengunggah awal template bersama tingkat jurusan pada data awal tercatat sebagai **Staff TU Jurusan** (bukan Admin Prodi TI), agar informasi di kolom `DIPERBARUI` konsisten dengan kepemilikan unit template.
25. Sebagai **Staff TU** yang mengakses `/staff/templates` melalui layar sempit/mobile, saya ingin tata letak kartu responsif tetap rapi dengan tombol `Unduh`, ikon `Preview`, dan dropdown `⋮` yang mudah diklik tanpa terpotong layar.

## Implementation Decisions

1. **Pemisahan Model Izin Mutasi Template (Update vs Lifecycle/Destructive)**:
   - Model `DocumentTemplate` memisahkan evaluasi kewenangan menjadi dua tingkat yang tegas:
     - **Hak pembaruan (`can_edit` / `can_manage` untuk edit metadata, unggah versi baru, aktivasi versi)**: diberikan kepada **Staff TU Jurusan** (untuk unit jurusan & seluruh prodi anaknya) dan **Staff TU Program Studi** (untuk unit prodinya sendiri **dan** unit jurusan induknya). Selalu `false` untuk **Staff TU Keuangan** dan untuk template global (`academic_unit_id IS NULL`).
     - **Hak siklus hidup destruktif (`can_delete` / `can_toggle_active`)**: diberikan kepada **Staff TU Jurusan** (untuk unit jurusan & seluruh prodi anaknya) dan **Staff TU Program Studi** **hanya** untuk template milik unit prodinya sendiri (`template_unit_id === staff_unit_id`). Selalu `false` bagi **Staff TU Program Studi** pada template milik jurusan induk, bagi **Staff TU Keuangan**, dan bagi template global.
   - Setiap baris hasil query daftar template Staff TU menyertakan metadata cakupan unit yang diperlukan tampilan (nama unit/label cakupan seperti nama Prodi, nama Jurusan, atau `Global`, tipe unit, serta kedua flag izin di atas).

2. **Penegakan Otorisasi di Controller Manajemen Template Staff TU**:
   - Endpoint `uploadVersion`, `activateVersion`, dan `update` mensyaratkan hak pembaruan (`can_edit`).
   - Endpoint `delete` mensyaratkan hak destruktif (`can_delete`), mengembalikan HTTP `403` bila dipanggil oleh **Staff TU Program Studi** pada template tingkat jurusan, oleh **Staff TU Keuangan**, atau pada template global.
   - Pada endpoint `update`:
     - Jika pengguna tidak memiliki hak ubah status (`can_toggle_active === false`, misalnya **Staff TU Program Studi** menyunting template jurusan), perubahan nilai `is_active` dari nilai tersimpan ditolak atau dicegah (nilai `is_active` wajib dipertahankan sama dengan kondisi saat ini; upaya paksa mengubah status ke nonaktif/aktif ditolak dengan `403` atau validasi eksplisit yang tidak memutasi `is_active`).
     - Kepemilikan `academic_unit_id` template tidak berubah saat `update`.
     - Validasi pilihan `document_type_id` saat menyunting template tingkat jurusan ketat terhadap daftar **Jenis Dokumen** berlingkup jurusan terkait atau global saja (menolak **Jenis Dokumen** yang `academic_unit_id`-nya milik prodi anak tertentu).
   - Endpoint `upload` (`+ Tambah Template`) tetap menyimpan template baru dengan `academic_unit_id` milik unit **Staff TU** pembuat (Prodi untuk **Staff TU Program Studi**, Jurusan untuk **Staff TU Jurusan**).
   - Resolusi template pada endpoint pengelolaan (`versions`, `update`, `uploadVersion`, `activateVersion`, `delete`) mengizinkan memuat template berstatus `is_active = 0` agar template nonaktif tetap dapat dikelola/diaktifkan kembali, sedangkan endpoint konsumsi/unduh atau katalog **Mahasiswa** tetap menghormati aturan aktif yang berlaku.

3. **Visibilitas Template Nonaktif pada Daftar Staff TU**:
   - Query daftar `/staff/templates` (`buildStaffTemplateWhere` dan paginasinya) menghapus pembatasan `dt.is_active = 1` sehingga template aktif maupun nonaktif dalam cakupan unit tampil pada layar pengelolaan **Staff TU** (diurutkan konsisten dan menampilkan badge `Nonaktif` saat `is_active = 0`).
   - Query katalog **Mahasiswa** (`getTemplatesForUser`) dan pemilihan template pada formulir pengajuan tetap memfilter ketat `dt.is_active = 1`.

4. **Perampingan Tampilan Kolom `TEMPLATE`, Kolom `AKSI`, dan Modal Edit Info**:
   - **Kolom `TEMPLATE`**: hanya merender ikon dokumen, judul template (tautan ke halaman Riwayat Versi), badge kategori, badge cakupan unit (label ringkas unit pemilik, mis. nama unit prodi/jurusan atau `Global`), serta badge `Nonaktif` bila `is_active = 0`. Elemen nama berkas `.docx` mentah dan badge hijau `Preview PDF` dihapus dari tabel utama.
   - **Kolom `AKSI`**: merender tombol primer **`Unduh`**, tombol ikon **`Preview`** (hanya jika `can_preview_inline` benar, dengan atribut `title`/`aria-label` aksesibel), dan tombol pemicu menu **`⋮`** (*kebab menu*) dengan panel dropdown mengambang (*floating* agar tidak terpotong `overflow-x: auto` tabel).
   - Isi menu dropdown **`⋮`**:
     - Selalu menampilkan *Riwayat Versi* (tautan ke halaman versi).
     - Menampilkan *Unggah Versi Baru* dan *Edit Info* bila `can_edit` benar.
     - Menampilkan pemisah dan aksi berbahaya *Hapus* bila `can_delete` benar.
   - Interaksi dropdown **`⋮`**: membuka/menutup saat diklik, menutup dropdown baris lain secara eksklusif, menutup saat klik di luar area menu atau menekan `Escape`, dan menutup otomatis ketika item yang memicu modal (*Edit Info* / *Unggah Versi Baru*) diklik.
   - **Modal Edit Info**:
     - Menyaring/menyesuaikan opsi **Jenis Dokumen** ketika membuka modal untuk template tingkat jurusan sehingga hanya jenis berlingkup jurusan terkait atau global yang dapat dipilih.
     - Menyembunyikan atau menonaktifkan kontrol checkbox *Aktif/Nonaktif* beserta keterangan singkat ketika `can_toggle_active` bernilai `false` (mis. **Staff TU Program Studi** menyunting template jurusan).
   - **Halaman Riwayat Versi**: menggunakan hak pembaruan (`can_edit`) untuk menentukan visibilitas tombol *Unggah Versi Baru* dan *Jadikan versi aktif*, sehingga **Staff TU Program Studi** dapat melakukan unggah versi dan *rollback* pada template jurusan dari halaman ini juga.

5. **Konsistensi Data Awal (*Seed*) & Pembaruan Dokumentasi**:
   - Data awal untuk template bersama tingkat jurusan JTIK (template id 6–10 beserta versi perdananya) diperbarui agar `uploaded_by` merujuk ke akun **Staff TU Jurusan** JTIK (bukan Admin Prodi TI).
   - Definisi peran pada `GLOSSARY.md` dan keputusan arsitektur pada ADR-0024 telah diselaraskan dengan seluruh aturan di atas.

## Testing Decisions

1. **Prinsip Pengujian yang Baik**:
   - Pengujian hanya memverifikasi **perilaku eksternal yang dapat diamati** (status HTTP, flash/redirect, perubahan nyata pada basis data, pencatatan **Log Audit** dan **Notifikasi**, serta elemen fungsional HTML yang ter-render), bukan detail implementasi internal atau struktur helper privat.
   - Pengujian menjalankan skenario lintas peran secara nyata terhadap basis data PostgreSQL uji dengan pembersihan data sementara di blok `finally` agar deterministik dan bebas *side effect*.

2. **Seam Pengujian Utama (Tunggal & Tertinggi)**:
   - Seluruh skenario utama diuji melalui satu seam tingkat controller penuh: mengeksekusi metode-metode `Staff\TemplateController` (`index`, `versions`, `upload`, `uploadVersion`, `activateVersion`, `update`, `delete`) melalui `IsolatedPhpRunner` terhadap database PostgreSQL nyata.
   - Modul yang diuji melalui seam ini mencakup:
     - Otorisasi dan cakupan mutasi pada `DocumentTemplate` & `Staff\TemplateController` untuk peran **Staff TU Program Studi**, **Staff TU Jurusan**, dan **Staff TU Keuangan** pada template Prodi sendiri, template Prodi saudara, template Jurusan induk, template Jurusan lain, serta template Global.
     - Validasi penguncian **Jenis Dokumen** tingkat jurusan saat edit, pencegahan ubah status `is_active` & `delete` (`403`) oleh **Staff TU Program Studi** pada template jurusan, serta pengiriman **Notifikasi** & pencatatan **Log Audit**.
     - Visibilitas template `Nonaktif` pada `/staff/templates` (termasuk kemampuan reaktivasi oleh **Staff TU Jurusan** dan ketersembunyiannya pada katalog **Mahasiswa** lewat `DocumentTemplate::getTemplatesForUser`).
     - Struktur antarmuka ter-render pada `/staff/templates` (kolom `TEMPLATE` ringkas dengan badge unit, tanpa nama file mentah & tanpa badge `Preview PDF`; kolom `AKSI` dengan `Unduh`, ikon `Preview`, dan dropdown `⋮` sesuai matriks hak akses) serta halaman Riwayat Versi.

3. **Prior Art & Penyesuaian Regresi di Codebase**:
   - Mengikuti pola pengujian yang sudah mapan pada `Issue03TemplateAndDocumentTypeGovernanceTest` dan `StaffDocumentTypeAndTemplateCatalogFixTest` (yang memakai `IsolatedPhpRunner`, fixture temporer dengan pembersihan `finally`, serta pengecekan HTTP status dan HTML output).
   - Menyesuaikan asersi HTML pada pengujian UI eksisting (`StaffTemplateSuratActionModalTest` dan `StaffDocumentTypeAndTemplateResponsiveTest`) agar selaras dengan tata letak kolom `TEMPLATE` dan pola aksi `Unduh` + ikon `Preview` + dropdown `⋮` yang baru, serta memverifikasi konsistensi pengunggah awal data seed.

## Out of Scope

- Perubahan aturan antrean pemeriksaan dokumen atau isolasi **Lingkup Pemeriksaan** (tetap mengikuti ADR-0018).
- Perubahan hak pengelolaan master **Jenis Dokumen** (tetap eksklusif milik **Staff TU Jurusan** dan **Master Admin**).
- Pemberian kemampuan membuat template baru langsung di tingkat jurusan oleh **Staff TU Program Studi**.
- Mekanisme *forking* / salinan *override* template per program studi.
- Perubahan tampilan katalog template di portal **Mahasiswa** (`/templates`) maupun portal **Master Admin**, selain menjaga agar template berstatus `Nonaktif` tetap tidak tampil pada katalog **Mahasiswa**.
- Penambahan filter baru (seperti filter status Aktif/Nonaktif atau filter Unit Pemilik) di bilah pencarian `/staff/templates`.

## Further Notes

- Keputusan tata kelola kolaborasi **Template Dokumen** tingkat jurusan ini telah didokumentasikan secara resmi pada **ADR-0024** (*Kolaborasi Pengelolaan Template Dokumen Tingkat Jurusan oleh Staff TU Program Studi*) dan diselaraskan dengan terminologi kanonik pada **GLOSSARY.md** (**Staff TU Program Studi**, **Staff TU Jurusan**, **Staff TU Keuangan**, **Template Dokumen**, **Jenis Dokumen**, **Unit Akademik**, **Penanda Sistem**, **Log Audit**, **Notifikasi**).
- Perhatikan penanganan CSS `overflow` pada pembungkus tabel responsif saat mengimplementasikan menu dropdown `⋮` agar panel menu tidak terpotong di dalam kontainer tabel (misalnya dengan positioning *fixed*/kalkulasi koordinat viewport atau penataan layer yang tepat pada layar desktop maupun mobile).
