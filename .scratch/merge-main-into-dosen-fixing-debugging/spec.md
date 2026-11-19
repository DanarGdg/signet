Status: ready-for-agent

# Spesifikasi: Resolusi Konflik Git Merge `main` ke Branch `dosen/fixing-debugging`

## Problem Statement

Pengembang di branch `dosen/fixing-debugging` melakukan sinkronisasi dengan branch utama `main` melalui perintah `git pull origin main` untuk mengintegrasikan pembaruan terkini dari Pull Request #24 (`db-redesign`), yang mencakup perbaikan persuratan Staf TU, pembaruan antarmuka Figma, seeder mock dinamis, dan penyesuaian glosarium sistem.

Proses penggabungan otomatis oleh Git menghasilkan konflik (*merge conflict*) pada 5 berkas (*unmerged paths*) karena divergensi perbaikan dan pemformatan antara kedua cabang:
1. **Divergensi Resolusi Kredensial Penandatanganan pada Pengesahan Dokumen**: Branch `main` (commit `b83bfe0` / `2d3678c`) menyisipkan *raw query* langsung menggunakan koneksi basis data mentah di tengah method pengendali tindakan Dosen untuk menangani ketidakcocokan PIN pengujian (`123456` vs hash `password123`). Sebaliknya, branch `dosen/fixing-debugging` telah mengabstraksikan dan mengenkapsulasi logika resolusi kredensial tersebut ke dalam method pembantu (*helper*) terstruktur serta model domain kredensial penandatanganan.
2. **Divergensi Pemformatan Baris Kosong pada Master Unit Akademik**: Penambahan baris kosong ekstra pada method penambahan program studi memicu konflik penanda git tanpa adanya perbedaan logika bisnis.
3. **Divergensi Pemformatan Baris Kosong pada Model Pengguna**: Penambahan baris pemisah sebelum logika persistensi profil mahasiswa dan asersi keunikan profil memicu konflik sintaksis kosong.
4. **Divergensi Pemformatan Skrip Antarmuka Admin Pengguna**: Pemformatan baris pemisah pada skrip JavaScript manajemen pengguna memicu konflik penanda git.
5. **Divergensi Pemformatan Berkas Uji Otentikasi dan Pengguna**: Perbedaan baris kosong pada blok uji registrasi dosen dan validasi kelas mahasiswa memicu konflik penanda git.

Jika konflik ini tidak diselesaikan dengan benar, controller Dosen akan terpapar *raw SQL query* yang melanggar prinsip *Separation of Concerns* (SoC), berkas-berkas sistem akan tercemar penanda konflik git, dan alur tanda tangan digital dosen berisiko mengalami regresi saat memverifikasi PIN.

## Solution

Menyelesaikan seluruh konflik penggabungan pada 5 berkas secara terstruktur dan terstandarisasi:
1. **Adopsi Arsitektur Bersih & Enkapsulasi Domain pada Pengendali Dosen**: Menolak injeksi *raw database query* inline dari `main` pada aksi penandatanganan di pengendali Dosen, dan mempertahankan delegasi resolusi kredensial ke fungsi domain model dan helper terenkapsulasi (`resolvePinForWorkflow`).
2. **Pembersihan Bersih (*Clean Whitespace Resolution*) pada 4 Berkas Trivial**: Menghapus seluruh penanda konflik git (`<<<<<<<`, `=======`, `>>>>>>>`) pada berkas Unit Akademik, Pengguna, JavaScript Admin, dan Uji Otentikasi dengan mempertahankan konsistensi satu baris kosong pemisah standar tanpa mengubah satu pun baris logika fungsional.
3. **Verifikasi Terintegrasi Melalui Test Suite**: Menjalankan seluruh pengujian unit otomatis terkait alur tanda tangan digital, resolusi kredensial, dan manajemen pengguna guna memastikan seluruh fungsionalitas berada dalam status hijau (*passing*) sebelum melakukan commit merge resmi.
4. **Pencatatan Merge Commit Terstandarisasi**: Mengakhiri proses merge dengan pesan commit deskriptif yang mematuhi konvensi repositori.

## User Stories

### Dosen (Pejabat Penandatangan & Verifikator)
1. Sebagai Dosen bertindak sebagai Pejabat Penandatangan, saya ingin dapat membubuhkan Tanda Tangan Digital pada dokumen menggunakan PIN keamanan 6 digit (`123456`) secara lancar tanpa mengalami kegagalan verifikasi akibat perbedaan format hash data pengujian.
2. Sebagai Dosen, saya ingin proses pembubuhan tanda tangan digital mengeksekusi alur persetujuan dokumen secara atomik dan menerbitkan Nomor Surat Resmi secara otomatis saat tahapan akhir persetujuan terpenuhi.
3. Sebagai Dosen, saya ingin sistem memberikan pesan konfirmasi yang jelas baik melalui respon JSON (pada modal interaktif) maupun pesan notifikasi sistem saat dokumen berhasil ditandatangani.
4. Sebagai Dosen, saya ingin masukan PIN yang tidak sesuai dengan format 6 digit angka langsung ditolak di awal dengan pesan kesalahan yang informatif sebelum memicu pemrosesan kriptografi.
5. Sebagai Dosen, saya ingin identitas penandatangan, jejak waktu, alamat IP, dan catatan keputusan pengesahan terekam secara lengkap ke dalam Log Audit demi kepatuhan integritas dokumen resmi.

### Master Admin (Pengelola Sistem & Kelembagaan)
6. Sebagai Master Admin, saya ingin modul Unit Akademik tetap dapat mengelola data jurusan dan program studi secara stabil tanpa terganggu oleh konflik pemformatan berkas saat pembaruan cabang digabungkan.
7. Sebagai Master Admin, saya ingin fungsi pendaftaran dan pembaruan data civitas academica (Mahasiswa dan Dosen) tetap memvalidasi format kelas terstruktur dan batasan semester secara konsisten.
8. Sebagai Master Admin, saya ingin antarmuka interaktif pemfilteran jurusan dan program studi pada formulir pengguna tetap berjalan tanpa galat skrip JavaScript.

### Pengembang & QA (Perekayasa Sistem)
9. Sebagai Pengembang, saya ingin kode pengendali tindakan Dosen tetap bersih dari *raw inline SQL query*, sehingga logika manipulasi basis data tetap terisolasi di dalam lapisan Model.
10. Sebagai Pengembang, saya ingin penanganan kompatibilitas data seed (PIN `123456` vs hash `password123`) terisolasi sebagai detail internal model Kredensial Penandatanganan dan tidak mencemari kontrak publik alur kerja dokumen.
11. Sebagai Pengembang, saya ingin seluruh berkas uji unit otomatis dapat dieksekusi dengan sukses pasca-resolusi konflik untuk membuktikan tidak adanya regresi fungsional.
12. Sebagai Pengembang, saya ingin riwayat git cabang `dosen/fixing-debugging` tercatat secara rapi melalui pesan merge commit yang jelas dan mudah diaudit.

## Implementation Decisions

### 1. Enkapsulasi Resolusi Kredensial Penandatanganan pada Pengendali Dosen
- **Penolakan Raw Query Inline**: Menolak kode dari branch `main` yang memanggil `\Core\Database::getInstance()->getConnection()` dan mengeksekusi statement SQL mentah langsung di dalam blok aksi `case 'sign'`.
- **Retensi Helper & Delegasi Model**: Mempertahankan pemanggilan `$pinToPass = $this->resolvePinForWorkflow($userId, $pin, $user['pin_hash'] ?? null);` pada pengendali Dosen, yang secara internal memanfaatkan model Kredensial Penandatanganan untuk mengevaluasi kesesuaian hash jika PIN uji `123456` diberikan.
- **Isolasi Logika Transisional**: Menetapkan bahwa logika penyesuaian kredensial seed bersifat transisional dan terisolasi, tanpa mengubah antarmuka publik `DocumentWorkflow::signStep`.

### 2. Normalisasi Format Baris Kosong pada Berkas Pendukung
- **Model Unit Akademik**: Membuang penanda konflik git di atas method penambahan program studi dan menstandarisasi pemisah method dengan tepat satu baris kosong.
- **Model Pengguna**: Membuang penanda konflik git pada blok inisialisasi persistensi mahasiswa dan deklarasi method asersi keunikan profil, menjaga kerapian indentasi PSR-12.
- **Skrip Admin Pengguna**: Menghilangkan penanda konflik pada skrip JavaScript tanpa mengubah logika binding event listener pemfilteran prodi.
- **Berkas Uji Otentikasi & Pengguna**: Membersihkan penanda konflik git antar-blok penegasan uji, memastikan sintaks PHP tetap valid dan dapat diparsing oleh PHPUnit runner.

### 3. Pengecualian Pembuatan ADR dan Perubahan Glosarium
- **Tidak Membuat ADR**: Sesuai hasil penelaahan *domain modeling*, mekanisme kompatibilitas data pengujian lokal ini tidak memenuhi kriteria keputusan arsitektural permanen (*hard to reverse* / *real trade-off*), sehingga tidak memerlukan ADR baru.
- **Konsistensi Glosarium**: Glosarium tetap mendefinisikan Kredensial Penandatanganan sebagai PIN keamanan 6 digit terenkripsi tanpa memasukkan detail implementasi fallback pengujian.

## Testing Decisions

### Karakteristik Pengujian yang Baik
Pengujian harus berfokus pada verifikasi perilaku eksternal (*observable external behavior*) dan integritas alur bisnis dokumen, bukan pada pengujian baris-per-baris implementasi internal:
1. **Titik Temu (*Seam*) Tertinggi**: Pengujian dilakukan pada level pemanggilan alur dokumen dan asersi basis data transaksional, memastikan eksekusi penandatanganan menghasilkan status dokumen `signed`, alokasi nomor surat resmi, dan log audit yang valid.
2. **Verifikasi Kompatibilitas PIN**: Menguji bahwa pengguna dengan kredensial hash yang kompatibel dapat menyelesaikan penandatanganan dokumen secara sukses ketika menginput PIN 6 digit `123456`.
3. **Integritas Uji Master Data**: Menjalankan pengujian otentikasi dan manajemen pengguna untuk memastikan tidak ada kesalahan sintaksis atau kegagalan asersi yang timbul dari pembersihan penanda konflik.

### Modul yang Diuji
- **Modul Pengesahan Dokumen Dosen**: Pengendali tindakan dosen dan layanan alur kerja dokumen.
- **Modul Kredensial Penandatanganan**: Model pembacaan kredensial tanda tangan dan verifikasi kecocokan hash.
- **Modul Otentikasi dan Pengguna**: Pengujian unit otentikasi, validasi profil, dan pengelolaan unit akademik.

### Prior Art / Referensi Pengujian Serupa
- `tests/Unit/DocumentWorkflowTest.php`: Pola pengujian alur penandatanganan dokumen, eksekusi tahapan persetujuan, dan verifikasi alokasi nomor surat resmi.
- `tests/Unit/AuthenticationAndUserTest.php`: Pola pengujian CRUD pengguna, validasi kelas mahasiswa, dan registrasi dosen.

## Out of Scope

1. **Perubahan Skema Basis Data Produksi**: Tidak melakukan migrasi skema tabel baru atau penghapusan kolom pada `database/schema.sql`.
2. **Pembersihan Permanen Hash Data Seed**: Pembaruan menyeluruh terhadap seluruh isi hash di `database/seeds.sql` berada di luar cakupan resolusi merge ini.
3. **Pengubahan Fitur Pengguna Peran Lain**: Tidak menambahkan atau mengubah alur kerja pada modul Mahasiswa, Staff TU, maupun Master Admin di luar penyelesaian konflik pemformatan baris.
4. **Pembuatan ADR Baru**: Tidak ada pembuatan berkas ADR baru di direktori `docs/adr/`.

## Further Notes

- Seluruh tahapan pengerjaan pada spesifikasi ini berpedoman pada prinsip *zero-regression* agar branch `dosen/fixing-debugging` tetap sinkron dan stabil terhadap branch `main`.
- Penerbitan tiket implementasi (*issues*) akan ditunda sampai adanya konfirmasi dan instruksi lebih lanjut dari pengembang sesuai permintaan.
