Status: ready-for-agent

# Spesifikasi Implementasi: Slicing UI & Alur Modul Dosen (Minta Surat & Riwayat)

## Problem Statement

Pengguna dengan peran Dosen (`penandatangan` dan `verifikator`) di sistem Signet belum memiliki antarmuka khusus untuk:
1. Mengajukan pembuatan surat dinas/kegiatan kepada Staff TU secara terstruktur tanpa harus berkomunikasi di luar sistem.
2. Melacak status kemajuan draf surat dinas yang mereka minta secara transparan (apakah sedang diperiksa TU, ditandatangani pejabat, atau sudah siap unduh).
3. Melihat catatan audit riwayat dokumen sivitas akademika yang pernah mereka tanda tangani, setujui (ACC), tolak, atau alihkan beserta nomor dokumen sah dan rentang waktu aktivitasnya.

Selain itu, navigasi saat ini masih menggunakan sidebar mahasiswa atau staff TU, sehingga menu dan hak akses dosen belum terisolasi sesuai rancangan desain Figma pada kanvas "DOSEN".

## Solution

Mengimplementasikan modul antarmuka Dosen yang mencakup:
1. **Layout & Navigasi Dosen**: Layout khusus dosen (`layouts/dosen.php`) dan sidebar navigasi (`components/sidebar-dosen.php`) dengan skema warna primer `#0C7D9E`, aksen `#FFCC00`, dan tipografi `DM Sans`.
2. **Modul Minta Surat**:
   - Halaman daftar permintaan surat dengan tab filter status (`Semua`, `Dalam Proses`, `Selesai`, `Ditolak`) dan state kosong (*empty state*).
   - Form wizard pembuatan permintaan surat lengkap dengan validasi jenis surat, tanggal kegiatan, batas waktu kebutuhan, pemilihan admin penanganan (Prodi TI vs Jurusan), usulan penandatangan, dropzone berkas lampiran (PDF/Excel/Word), serta sticky bottom action bar.
   - Modal konfirmasi permintaan terkirim.
   - Halaman detail permintaan surat yang menampilkan alur pelacakan vertikal (Diajukan -> Diperiksa TU -> Surat Diajukan -> Terkirim ke Anda), informasi surat, serta preview/download berkas surat hasil pemrosesan Staff TU.
3. **Modul Riwayat Tindakan Dokumen**:
   - Halaman riwayat audit tindakan otorisasi dosen dengan filter pencarian instan (nama dokumen/kode pengajuan) dan filter periode waktu (30 Hari Terakhir).
   - Tabel riwayat komprehensif 10 kolom (*No. Pengajuan, Nama Dokumen, Pemohon, Prodi, Semester & Kelas, Tindakan Saya, Peran, No. Dokumen Sah, Waktu, Aksi*) serta empty state ketika belum ada arsip dokumen yang ditindaklanjuti.
   - Paginasi data table yang responsif.

## User Stories

1. Sebagai Dosen, saya ingin mengakses halaman daftar permintaan surat di `/dosen/minta-surat`, sehingga saya dapat memantau seluruh surat dinas yang pernah saya ajukan ke Staff TU.
2. Sebagai Dosen, saya ingin melihat indikator status yang jelas (*Baru*, *Diproses*, *Selesai*, *Ditolak*) pada setiap kartu/baris permintaan surat, sehingga saya tahu di tahap mana surat saya sedang dikerjakan.
3. Sebagai Dosen, saya ingin membuka form pengajuan surat di `/dosen/minta-surat/create`, sehingga saya dapat meminta Staff TU membuatkan draf surat dinas resmi.
4. Sebagai Dosen, saya ingin memilih jenis surat dari daftar templat yang tersedia atau memilih jenis lainnya, sehingga Staff TU mendapatkan konteks format surat yang tepat.
5. Sebagai Dosen, saya ingin menentukan tanggal kegiatan dan batas waktu (*needed by*) pengambilan surat, sehingga Staff TU dapat memprioritaskan penyelesaian surat sebelum tenggat waktu.
6. Sebagai Dosen, saya ingin memilih unit admin penanganan (*Admin Prodi TI* atau *Admin Jurusan*), sehingga permohonan surat masuk ke antrean TU yang berwenang.
7. Sebagai Dosen, saya ingin mengunggah berkas pendukung (PDF, Word, Excel) melalui dropzone interaktif, sehingga berkas acuan langsung diterima oleh Staff TU.
8. Sebagai Dosen, saya ingin melihat sticky bottom action bar saat mengisi form panjang, sehingga saya dapat dengan mudah membatalkan atau mengirim permohonan tanpa harus menggulir ke paling bawah.
9. Sebagai Dosen, saya ingin melihat modal konfirmasi setelah berhasil mengirim permohonan, sehingga saya yakin permohonan telah tercatat ke antrean sistem.
10. Sebagai Dosen, saya ingin membuka halaman detail permintaan surat di `/dosen/minta-surat/{id}`, sehingga saya dapat memeriksa riwayat catatan TU dan mengunduh berkas surat yang telah selesai ditandatangani.
11. Sebagai Dosen, saya ingin mengakses halaman riwayat di `/dosen/riwayat`, sehingga saya dapat melihat rekam jejak semua dokumen sivitas akademika yang pernah saya tanda tangani atau setujui.
12. Sebagai Dosen, saya ingin memfilter tabel riwayat berdasarkan kata kunci nama dokumen atau nomor pengajuan, sehingga saya dapat menemukan dokumen lama dengan cepat.
13. Sebagai Dosen, saya ingin memfilter riwayat berdasarkan periode waktu (misalnya: 30 Hari Terakhir), agar tampilan riwayat tetap ringkas dan relevan.
14. Sebagai Dosen, saya ingin melihat badge tindakan otorisasi yang spesifik (*Tanda Tangan*, *ACC*, *Ditolak*, *Dialihkan*) beserta peran saat tindakan dilakukan (*Kajur*, *Dosen Wali*, dsb.), sehingga saya memiliki bukti otorisasi yang sah.
15. Sebagai Dosen, saya ingin melihat empty state yang informatif ketika belum ada riwayat tindakan dokumen, sehingga antarmuka tetap ramah dan jelas.
16. Sebagai Dosen, saya ingin memiliki sidebar khusus dosen yang persis dengan desain Figma, sehingga saya dapat bernavigasi dengan mudah antara Beranda, Minta Surat, dan Riwayat.

## Implementation Decisions

1. **Namespace Controller & Pola MVC**:
   - Controller dosen ditempatkan pada `App\Controllers\Dosen\MintaSuratController` dan `App\Controllers\Dosen\RiwayatController`.
   - Menggunakan base controller `Core\Controller` dengan middleware otorisasi role Dosen (`auth`, `role:penandatangan,verifikator`).

2. **Arsitektur Layout & Komponen View**:
   - Layout utama dosen di `app/Views/layouts/dosen.php` dengan pembagian Topbar, Sidebar Dosen, dan Main Content Container.
   - Komponen sidebar di `app/Views/components/sidebar-dosen.php` memuat menu:
     - Beranda (`/dosen/dashboard` atau `/dashboard`)
     - Perlu Tindakan (Dropdown: Tanda Tangan, ACC)
     - Tanda Tangan Sendiri (`/self-sign`)
     - Minta Surat (`/dosen/minta-surat`)
     - Riwayat (`/dosen/riwayat`)
     - Verifikasi Dokumen (`/verification`)
     - Pengaturan (Tanda Tangan Saya, Keamanan PIN)
   - Views Minta Surat di:
     - `app/Views/dosen/minta-surat/index.php` (Daftar & status tab)
     - `app/Views/dosen/minta-surat/create.php` (Form wizard & sticky bar)
     - `app/Views/dosen/minta-surat/detail.php` (Detail pelacakan vertikal & berkas)
   - Views Riwayat di:
     - `app/Views/dosen/riwayat/index.php` (Tabel 10 kolom, filter search, filter periode, dan empty state)

3. **Integrasi Basis Data & Skema Bersama**:
   - Menggunakan tabel `permintaan_dosen` dan `lampiran_permintaan_dosen` yang sudah ada dari modul Staff TU untuk menjamin konsistensi data dua arah.
   - Penyimpanan berkas lampiran diarahkan ke direktori `storage/uploads/permintaan_dosen/` dengan nama berkas unik yang aman.
   - Query riwayat dosen mengambil data relasi dari tabel `signatures` yang berelasi ke `documents`, `users`, `academic_units`, dan `signature_requests` untuk menyajikan kolom *No. Pengajuan, Nama Dokumen, Pemohon, Prodi, Tindakan Saya, Peran, No. Dokumen Sah, Waktu*.

4. **Kesesuaian Desain & Token Warna (Figma)**:
   - Primary: `#0C7D9E`
   - Secondary / Accent: `#FFCC00`
   - Content Background: `#F5F6FA`
   - Dark Heading: `#0B1F3A`, `#064559`
   - Muted Text: `#5B6B82`, `#737780`
   - Border / Stroke: `#DDE3EC`
   - Font Family: `DM Sans` dengan varian `IBM Plex Mono` untuk kode pengajuan / nomor surat.

## Testing Decisions

- Pengujian antarmuka dilakukan pada lapisan perilaku eksternal (*external behavior* / HTTP response & DOM rendering):
  1. Pengujian routing dan hak akses role dosen untuk URL `/dosen/minta-surat`, `/dosen/minta-surat/create`, dan `/dosen/riwayat`.
  2. Pengujian pengiriman form pembuatan surat dosen (validasi kolom wajib, penanganan berkas lampiran, dan penambahan rekaman pada tabel `permintaan_dosen`).
  3. Pengujian penyaringan data riwayat dosen berdasarkan kata kunci pencarian dan filter periode.
  4. Pengujian rendering visual dan responsivitas layout dosen di browser lokal.

## Out of Scope

- Implementasi sistem tanda tangan digital kriptografi / sertifikat elektronik pihak ketiga (BSrE/ESign) di luar spesimen PIN dan tanda tangan kanvas lokal yang sudah ada.
- Fitur administrasi master program studi / fakultas (dikelola oleh Master Admin).
- Fitur chat interaktif real-time di halaman permintaan surat (catatan konvensional sudah mencukupi).

## Further Notes

- Seluruh implementasi mengikuti pedoman domain pada `GLOSSARY.md` dan keputusan arsitektur pada `docs/adr/0001-dosen-module-architecture-and-layout-separation.md` serta `docs/adr/0002-permintaan-dosen-shared-schema-integration.md`.
