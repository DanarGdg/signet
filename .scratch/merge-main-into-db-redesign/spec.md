Status: ready-for-agent

# Spesifikasi: Resolusi Konflik Git Merge `main` ke Branch `db-redesign`

## Problem Statement

Pengembang di branch `db-redesign` melakukan sinkronisasi dengan branch utama `main` melalui perintah `git pull origin main` untuk mengintegrasikan pembaruan terkini dari Pull Request #22 (Master Admin & Manajemen Pengguna) dan Pull Request #23 (Penyelarasan Alur Mahasiswa). 

Proses penggabungan otomatis oleh Git menghasilkan konflik (*merge conflict*) pada 13 berkas (*unmerged paths*) karena adanya divergensi arsitektural dan implementasi antarmuka antara kedua branch:
1. **Divergensi Penghapusan Unit Akademik**: Branch `db-redesign` sebelumnya menerapkan penonaktifan unit (*soft delete* dengan mengatur status `is_active = 0`), sedangkan branch `main` telah membakukan penghapusan permanen berkaskade (*permanent cascade delete*) yang membersihkan seluruh data relasi (pengguna, dokumen, template, tiket, log audit) dan berkas fisik terkait di media penyimpanan server.
2. **Divergensi Format Kelas dan Batasan Semester Mahasiswa**: Branch `db-redesign` masih mengizinkan semester hingga rentang fleksibel (1–14) dan nama kelas teks bebas, sedangkan branch `main` mewajibkan validasi ketat semester 1–8 serta format kelas terstruktur yang mendukung kode prodi, jalur kemitraan kerja sama industri (CCIT, MSU, JGU), dan rombongan belajar (A/B/C).
3. **Divergensi Antarmuka Sidebar Staf TU**: Branch `db-redesign` telah membersihkan kartu profil dan tombol keluar dari bagian bawah sidebar untuk mengeliminasi redundansi visual terhadap bilah atas (*topbar*), sedangkan branch `main` menyertakan variabel pendukung gelar peran dan nama unit di bagian atas sidebar yang memicu konflik deklarasi.
4. **Divergensi Alur Lingkup Pemeriksaan Dokumen**: Branch `db-redesign` telah mengembangkan komponen pemilihan kartu radio interaktif antara penanganan Staf TU dan pengajuan langsung ke Dosen pada formulir jenis dokumen, yang belum ada pada branch `main`.
5. **Divergensi Helper Notifikasi Flash & Pengujian Otomatis**: Helper controller pada `db-redesign` masih memanipulasi sesi flash secara langsung, sementara branch `main` telah menyatukan delegasi ke helper terpusat serta memperluas cakupan uji unit kelembagaan.

Kegagalan menyelesaikan konflik-konflik ini secara sistematis akan menghambat kelancaran pengujian, memicu inkonsistensi perilaku penghapusan data, dan menyebabkan ketidaksinkronan antarmuka pengguna pada modul persuratan.

## Solution

Menyelesaikan seluruh konflik penggabungan pada 13 berkas secara terpadu dengan keputusan arsitektur bersama:
1. **Adopsi Penghapusan Permanen Berjenjang**: Menerapkan penghapusan permanen jurusan dan program studi dari `main` dengan transaksi atomik dan pembersihan berkas fisik, mengeliminasi logika penonaktifan lama pada controller, model, dan tampilan admin.
2. **Standardisasi Format Kelas Kerja Sama & Batasan Semester**: Mengadopsi skema kelas terstruktur, dropdown dinamis berbasis JavaScript, dan validasi model dari `main` untuk memastikan integritas data mahasiswa.
3. **Harmonisasi Sidebar Staf TU**: Mempertahankan keputusan eliminasi footer profil dan tombol keluar dari `db-redesign`, dengan menyederhanakan penentuan kewenangan admin jurusan tanpa menyisakan variabel yang tidak terpakai.
4. **Retensi Peningkatan Visual Jenis Dokumen**: Mempertahankan kartu radio interaktif penentuan lingkup pemeriksaan (Staf TU vs Dosen langsung) pada formulir penambahan dan pengubahan jenis dokumen dari `db-redesign`.
5. **Penyelarasan Helper Flash & Eksekusi Uji Lengkap**: Mengadopsi delegasi flash message terpusat dan memperbarui berkas uji unit serta pelari skrip untuk memvalidasi seluruh fungsionalitas sebelum melakukan *merge commit* lokal.

## User Stories

### Master Admin (Pengelola Kelembagaan & Pengguna Sistem)
1. Sebagai Master Admin, saya ingin menghapus Jurusan beserta seluruh Program Studi di dalamnya secara permanen dan atomik, agar struktur kelembagaan yang dibubarkan tidak meninggalkan data yatim pada basis data.
2. Sebagai Master Admin, saya ingin penghapusan Program Studi secara permanen turut menghapus seluruh akun mahasiswa, staf, dokumen, template, dan tiket terkait tanpa merusak data Jurusan induknya, agar pembersihan unit berjalan tuntas.
3. Sebagai Master Admin, saya ingin berkas fisik di media penyimpanan yang terkait dengan dokumen dan template unit yang dihapus dibersihkan secara otomatis, agar ruang penyimpanan server tidak terbuang oleh berkas tak berelasi.
4. Sebagai Master Admin, saya ingin akun Dosen yang memiliki afiliasi pada unit lain tetap dipertahankan saat unit homebase dihapus, agar penugasan dosen di unit aktif lainnya tidak terputus.
5. Sebagai Master Admin, saya ingin mendapatkan modal konfirmasi peringatan tegas dengan pesan yang jelas saat hendak menghapus Jurusan atau Program Studi secara permanen, agar tindakan tidak sengaja dapat dicegah.
6. Sebagai Master Admin, saya ingin setiap tindakan penghapusan permanen unit kelembagaan tercatat secara rinci di Log Audit beserta jumlah akun, dokumen, dan template yang terhapus, agar kepatuhan administratif tetap dapat dipertanggungjawabkan.
7. Sebagai Master Admin, saya ingin mendaftarkan mahasiswa dengan pilihan Jalur Kerja Sama (CCIT, MSU, JGU, atau reguler), agar mahasiswa kemitraan terdata secara akurat.
8. Sebagai Master Admin, saya ingin pilihan Semester mahasiswa dibatasi secara valid pada rentang angka 1 sampai 8, agar konsisten dengan jenjang pendidikan diploma dan sarjana terapan.
9. Sebagai Master Admin, saya ingin formulir admin secara dinamis membentuk pilihan nama Kelas berdasarkan kombinasi kode Program Studi, jalur kerja sama, semester, dan abjad rombel (A, B, C), agar kesalahan pengetikan nama kelas dapat dihindari.
10. Sebagai Master Admin, saya ingin dapat memfilter daftar mahasiswa berdasarkan semester (1–8) dan status aktif pada direktori pengguna, agar pencarian civitas academica lebih efisien.
11. Sebagai Master Admin, saya ingin sistem menolak penyimpanan data mahasiswa jika nama kelas tidak sinkron dengan semester atau jalur kerja sama yang dipilih, agar konsistensi data profil selalu terjaga.

### Staff TU (Pemeriksa Antrean & Pengelola Persuratan)
12. Sebagai Staff TU, saya ingin navigasi sidebar tidak menampilkan kartu profil dan tombol keluar di bagian bawah yang menduplikasi menu bilah atas, agar ruang antarmuka sidebar lebih lapang dan rapi.
13. Sebagai Staff TU tingkat Jurusan, saya ingin menu Jenis Dokumen tetap muncul secara spesifik pada sidebar saya, agar saya dapat mengelola blueprint surat resmi tingkat jurusan.
14. Sebagai Staff TU tingkat Program Studi, saya ingin menu Jenis Dokumen disembunyikan dari sidebar saya, agar kewenangan master data dibatasi sesuai lingkup wewenang.
15. Sebagai Staff TU, saya ingin dapat memilih Lingkup Pemeriksaan jenis dokumen secara visual melalui kartu pilihan interaktif (antara verifikasi Staf TU atau alur langsung ke Dosen), agar penentuan alur persetujuan lebih intuitif.
16. Sebagai Staff TU, saya ingin notifikasi keberhasilan atau kegagalan aksi pengajuan ditampilkan secara konsisten menggunakan komponen flash alert sistem, agar informasi status transaksi selalu jelas terbaca.

### Mahasiswa (Pemohon Dokumen Akademik)
17. Sebagai Mahasiswa jalur kemitraan kerja sama industri, saya ingin nama kelas lengkap saya (misalnya `TK01 CCIT 5B`) tersimpan utuh tanpa pemotongan karakter, agar identitas akademik saya diakui pada berkas persuratan resmi.
18. Sebagai Mahasiswa, saya ingin pengajuan dokumen berlingkup dosen langsung diteruskan ke pejabat penandatangan tanpa tertahan di antrean Staf TU, agar efisiensi penerbitan surat dinas meningkat.

### Pengembang & QA (Penguji Sistem)
19. Sebagai Pengembang, saya ingin helper flash controller mendelegasikan pemanggilan ke helper Flash global, agar pemanggilan notifikasi alert seragam di seluruh pengendali aplikasi.
20. Sebagai Pengembang, saya ingin skrip uji unit memverifikasi validitas format kelas mahasiswa dan skenario penghapusan permanen unit akademik, agar tidak ada regresi fungsional yang lolos ke tahap produksi.
21. Sebagai Pengembang, saya ingin seluruh pengujian otomatis lulus verifikasi sebelum *merge commit* lokal dibuat, agar branch stabil dan siap dipakai bekerja.

## Implementation Decisions

### 1. Modul Manajemen Unit Akademik (Master Admin)
- Mengadopsi mekanisme penghapusan permanen dari branch utama. Operasi penghapusan mengeksekusi penghapusan kaskade berurutan di dalam transaksi database yang dilindungi penguncian pesimistik (`FOR UPDATE`) pada baris terkait.
- Mengeliminasi method penonaktifan unit (*soft delete*) pada model unit akademik dan controller admin.
- Integrasi rutin pembersihan berkas fisik penyimpanan untuk menghapus file PDF dokumen resmi, draf versi lampiran, dan template surat yang tidak lagi dirujuk oleh rekaman mana pun di basis data.
- Menyesuaikan tampilan daftar jurusan dan prodi agar tombol aksi memicu penghapusan permanen dengan pesan konfirmasi yang transparan mengenai dampak kehilangan data.
- Memperbarui pencatatan Log Audit untuk merekam kuantitas entitas yang dihapus permanen.

### 2. Modul Manajemen Pengguna & Mahasiswa (Master Admin)
- Mengadopsi standarisasi format nama kelas mahasiswa dengan pola ekspresi reguler yang mewajibkan kode prodi, jalur kerja sama opsional (CCIT, MSU, JGU), semester aktif (1–8), dan kelompok kelas (A, B, atau C).
- Menerapkan batasan filter dan masukan semester mahasiswa pada rentang 1 hingga 8.
- Menyelaraskan form tambah dan ubah mahasiswa pada antarmuka admin dengan menyediakan elemen pemilihan jalur kerja sama, semester, dan dropdown kelas yang terisi secara otomatis melalui skrip pendukung.
- Menyelaraskan fungsi skrip antarmuka pengguna admin agar reaktif terhadap perubahan unit program studi, semester, maupun kemitraan saat mengisi form mahasiswa baru atau mengedit mahasiswa eksisting.

### 3. Komponen Navigasi Sidebar Staf TU
- Mempertahankan keputusan desain perampingan sidebar dengan menghilangkan footer profil pengguna dan tombol keluar redundan di bagian bawah.
- Mengadopsi logika verifikasi kewenangan unit tingkat jurusan secara mandiri tanpa mendefinisikan variabel bantu tampilan yang tidak lagi digunakan.

### 4. Modul Manajemen Jenis Dokumen (Staf TU)
- Mempertahankan antarmuka kartu radio seleksi alur pada formulir pembuatan dan pengubahan jenis dokumen.
- Memastikan fungsi skrip sinkronisasi lingkup pemeriksaan dapat beralih secara dinamis antara opsi antrean tata usaha dan opsi penandatanganan dosen langsung.

### 5. Controller Inti & Rangkaian Pengujian Otomatis
- Menyelaraskan helper penanganan flash message pada controller dasar agar memanggil helper sistem terpadu.
- Mengadopsi seluruh rangkaian pengujian unit otentikasi dan pengguna yang memvalidasi integritas kelas mahasiswa, batasan semester, serta skenario penghapusan permanen unit kelembagaan.
- Memperbarui skrip pelari pengujian rute master admin agar menyertakan uji penghapusan permanen unit akademik.

## Testing Decisions

### Karakteristik Uji yang Baik
- Uji berfokus pada kontrak eksternal sistem, respons kode status HTTP, validitas data yang tersimpan di basis data, dan integritas transaksi penghapusan tanpa bergantung pada implementasi internal privat.
- Pengujian memvalidasi penolakan format kelas yang tidak valid, penolakan semester di luar rentang 1–8, dan kepastian hilangnya data relasi pasca-penghapusan unit akademik.

### Modul yang Diuji
- **Uji Unit Otentikasi dan Pengguna**: Memvalidasi CRUD atomik pengguna, pembatasan semester mahasiswa (1–8), validasi format penamaan kelas kerja sama, dan verifikasi penghapusan permanen unit kelembagaan.
- **Uji Perutean Master Admin**: Memverifikasi seluruh rute manajemen unit kelembagaan dan pengguna dapat diakses oleh peran berwenang dan mengeksekusi aksi terkait tanpa galat server.
- **Uji Asap Global (*Smoke Test*)**: Memverifikasi seluruh endpoint HTTP GET di seluruh peran (Mahasiswa, Staf TU, Dosen, Master Admin) memberikan respons sukses (HTTP 200).

### Prior Art
- `tests/Unit/AuthenticationAndUserTest.php`: Pola pengujian model otentikasi, validasi profil, dan transaksi basis data.
- `bin/test-master-admin-routing.php`: Skrip uji integrasi tingkat tinggi untuk perutean modul Master Admin.
- `bin/smoke-test.php`: Skrip uji asap komprehensif untuk memastikan kesiapan seluruh antarmuka aplikasi.

## Out of Scope
- Penambahan jalur kerja sama kemitraan baru selain tiga jalur resmi yang sudah ditentukan (`CCIT`, `MSU`, `JGU`).
- Perubahan pada rancangan basis data di luar skema yang telah terakomodasi pada migrasi saat ini.
- Melakukan push otomatis ke repositori remote (`git push origin db-redesign`).

## Further Notes
- Seluruh 13 berkas unmerged akan diselesaikan dengan menghapus seluruh penanda konflik Git (`<<<<<<<`, `=======`, `>>>>>>>`).
- Setelah pengujian otomatis berhasil dan seluruh uji berwarna hijau, merge commit lokal akan dibuat dengan pesan yang merangkum resolusi ini.
