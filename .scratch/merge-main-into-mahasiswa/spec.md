Status: completed

# Spesifikasi: Resolusi Konflik Git Merge `main` & Integrasi Fitur Master Admin serta Penyelarasan Alur Pengajuan Mahasiswa

## Problem Statement

Pengembang di branch `mahasiswa` melakukan sinkronisasi dengan branch `main` melalui perintah `git pull origin main`. Operasi penggabungan otomatis (*auto-merge*) berhasil menyatukan 45 berkas, namun tertahan oleh satu konflik penggabungan pada konfigurasi koneksi basis data:

1. **Konflik Konfigurasi Basis Data**:
   - Branch `mahasiswa` mengubah target basis data menjadi `signet_db` untuk menyesuaikan dengan skema lokal aktif.
   - Branch `main` mengubah target basis data menjadi `db_signet`.
   - Pada lingkungan lokal pengembang, basis data `signet_db` tersedia dengan 27 tabel lengkap, sedangkan `db_signet` tidak ada pada server MySQL, sehingga aplikasi akan mengalami kegagalan koneksi jika menggunakan nama dari `main`.

2. **Divergensi Skema Kolom Mahasiswa**:
   - Branch `main` memperkenalkan dukungan penamaan kelas mahasiswa yang lebih panjang untuk jalur kerja sama (misalnya memuat kode prodi, jalur kemitraan, semester, dan kelompok) dengan kebutuhan panjang kolom hingga 50 karakter.
   - Basis data `signet_db` yang sedang berjalan masih menggunakan tipe data kolom kelas lama (panjang 20 karakter), sehingga berpotensi menimbulkan *data truncation error* saat data mahasiswa baru diproses.

3. **Perubahan Arsitektural Hak Akses dan Lingkup Pemeriksaan Dokumen**:
   - Branch `main` membawa perombakan besar Master Admin yang memisahkan peran staf tata usaha, membatasi antrean pemeriksaan berdasarkan unit akademik (`review_scope`), dan memvalidasi bahwa mahasiswa hanya dapat mengajukan jenis dokumen yang sesuai dengan program studinya.
   - Istilah-istilah kanonikal baru tersebut belum dibakukan ke dalam `GLOSSARY.md` dan belum memiliki catatan keputusan arsitektur (ADR).

---

## Solution

Menyelesaikan konflik penggabungan secara definitif dan menyelaraskan seluruh komponen sistem dengan keputusan:

1. **Resolusi Konfigurasi Basis Data**:
   - Menetapkan nama basis data `signet_db` sebagai target koneksi tunggal yang sah pada konfigurasi database, menghapus seluruh penanda konflik Git (`<<<<<<<`, `=======`, `>>>>>>>`).

2. **Sinkronisasi Skema Mahasiswa**:
   - Menerapkan pembaruan skema pada tabel mahasiswa untuk memperluas kolom kelas menjadi 50 karakter sehingga kompatibel penuh dengan format kelas kerja sama yang diperkenalkan oleh branch `main`.

3. **Retensi Perbaikan Perutean & Breadcrumb**:
   - Mempertahankan perbaikan penanganan URL relatif pada breadcrumb dokumen mahasiswa dan proteksi helper basis URL agar tidak menduplikasi skema HTTP/HTTPS.

4. **Pembakuan Model Domain & Catatan Keputusan Arsitektur**:
   - Mendaftarkan entitas kanonikal baru (*Master Admin*, *Unit Akademik*, dan *Lingkup Pemeriksaan*) ke dalam glosarium proyek.
   - Menerbitkan ADR-0010 mengenai penyelarasan unit akademik dan pembatasan lingkup pemeriksaan dokumen.

5. **Pengesahan Merge Commit Lokal**:
   - Menyelesaikan *merge commit* pada repositori Git lokal tanpa langsung mendorong (*push*) ke remote repositori agar pengembang dapat melakukan verifikasi mandiri terlebih dahulu.

---

## User Stories

### Mahasiswa (Pemohon Dokumen Akademik)
1. Sebagai Mahasiswa, saya ingin tetap dapat mengakses halaman pengajuan surat tanpa hambatan koneksi basis data, agar proses perkuliahan dan administrasi saya berjalan lancar.
2. Sebagai Mahasiswa, saya ingin formulir pengajuan hanya menampilkan jenis dokumen yang relevan dan dibuka oleh program studi saya, agar saya tidak salah memilih jalur administrasi persuratan.
3. Sebagai Mahasiswa, saya ingin mengajukan surat langsung kepada Dosen Tujuan jika jenis dokumen memiliki lingkup dosen, agar draf tidak tertahan di antrean staf tata usaha prodi.
4. Sebagai Mahasiswa dari kelas kerja sama atau kemitraan industri, saya ingin data kelas lengkap saya tersimpan dengan benar tanpa terpotong, agar identitas akademik saya diakui pada surat resmi.
5. Sebagai Mahasiswa, saya ingin navigasi breadcrumb pada riwayat dokumen saya mengarah ke URL yang benar dan valid, agar saya dapat kembali ke daftar pengajuan dengan lancar.
6. Sebagai Mahasiswa, saya ingin mendapatkan pesan peringatan yang jelas jika program studi akun saya belum terhubung di sistem, agar saya mengetahui tindakan apa yang harus saya lakukan kepada administrator.

### Staff TU (Pemeriksa & Pengelola Antrean Surat)
7. Sebagai Staff TU tingkat Program Studi, saya ingin hanya melihat antrean dokumen yang diajukan oleh mahasiswa di bawah unit program studi saya, agar beban kerja verifikasi saya terisolasi secara tertib.
8. Sebagai Staff TU tingkat Jurusan, saya ingin dapat memeriksa dokumen yang memiliki lingkup institusional tingkat jurusan, agar koordinasi persuratan antar prodi tetap terpusat.
9. Sebagai Staff TU, saya ingin detail pengajuan dari unit lain ditolak secara otomatis oleh sistem jika saya mencoba mengaksesnya secara langsung, agar kerahasiaan berkas antar unit akademik terlindungi.

### Master Admin (Pengelola Sistem Institusi)
10. Sebagai Master Admin, saya ingin modul pengelolaan pengguna dan unit akademik yang baru diintegrasikan dapat beroperasi normal di atas basis data utama, agar struktur kelembagaan kampus selalu mutakhir.
11. Sebagai Master Admin, saya ingin dapat mendaftarkan mahasiswa kelas kerja sama dengan format kelas yang baku tanpa mengalami kegagalan penyimpanan basis data.
12. Sebagai Master Admin, saya ingin hak akses antrean dan hak akses pembuatan dokumen terkontrol rapi berdasarkan relasi unit akademik pengguna, agar integritas alur kerja kampus terjaga.

---

## Implementation Decisions

1. **Konfigurasi Basis Data Tunggal**:
   - Menghapus penanda konflik pada konfigurasi koneksi PDO MySQL.
   - Mengunci nama basis data ke nama yang konsisten dengan basis data lokal aktif pengembang (`signet_db`).

2. **Pembaruan Definisi Kolom Mahasiswa**:
   - Memodifikasi atribut kolom nama kelas pada tabel data mahasiswa dari panjang 20 karakter menjadi 50 karakter dengan nilai baku yang aman.

3. **Harmonisasi Controller Mahasiswa dan Staf**:
   - Memastikan controller pengajuan mahasiswa memvalidasi keterhubungan unit akademik pemohon sebelum membuat draf dokumen.
   - Mengadopsi mekanisme penolakan akses lintas unit pada controller antrean staf tata usaha.
   - Mempertahankan jalur navigasi breadcrumb relatif pada modul dokumen mahasiswa.

4. **Pembakuan Istilah Glosarium**:
   - Memperbarui berkas glosarium proyek dengan mendefinisikan *Master Admin*, *Unit Akademik*, dan *Lingkup Pemeriksaan (Review Scope)* tanpa memasukkan detail teknis kodingan.

5. **Pencatatan Rekam Jejak Arsitektur (ADR-0010)**:
   - Mendokumentasikan keputusan pembagian wewenang antrean dokumen berdasarkan unit akademik ke dalam berkas ADR nomor urut 0010.

---

## Testing Decisions

### Karakteristik Uji yang Baik
- Pengujian berfokus murni pada perilaku eksternal sistem (respons HTTP, integritas alur pengajuan, dan keberhasilan eksekusi koneksi) tanpa menguji implementasi internal secara berlebihan.
- Uji koneksi memvalidasi bahwa seluruh rute dapat merender data tanpa galat koneksi basis data atau pengecualian sintaksis.

### Modul yang Diuji
- **Modul Koneksi Basis Data**: Memastikan singleton koneksi database berhasil terhubung ke basis data target.
- **Modul Pengajuan Mahasiswa**: Memastikan formulir pembuatan pengajuan dapat dibuka dan menampilkan jenis dokumen yang berhak diakses.
- **Modul Pemeriksaan Antrean Staf TU**: Memastikan pembatasan akses lintas unit berfungsi sebagaimana mestinya.
- **Skema Basis Data**: Memastikan struktur tabel mahasiswa siap menerima nama kelas hingga 50 karakter.

### Prior Art
- `bin/smoke-test.php`: Skrip uji otomatis tingkat tinggi yang menguji seluruh rute HTTP GET untuk seluruh peran pengguna dalam repositori.
- `tests/Unit/AuthenticationAndUserTest.php`: Pola pengujian model otentikasi dan unit akademik yang sudah ada di repositori.

---

## Out of Scope

- Penambahan fitur antarmuka visual baru di luar yang sudah dibawa oleh branch `main`.
- Perubahan pada alur penandatanganan digital dokumen PDF atau format spesimen tanda tangan.
- Pengunggahan otomatis kode ke repositori remote (`git push origin mahasiswa`).

---

## Further Notes

- Seluruh 45 berkas lain yang telah berhasil digabung secara otomatis oleh Git telah diverifikasi bebas dari konflik sintaksis.
- Resolusi ini memastikan branch `mahasiswa` siap beroperasi penuh dan selaras dengan fondasi Master Admin terbaru di `main`.
