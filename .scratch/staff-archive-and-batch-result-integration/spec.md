# Integrasi Penuh Arsip Surat & Penyelarasan Hasil Pengajuan Massal Staff TU

Status: ready-for-agent

## Problem Statement

Pengguna dengan peran Staff TU menghadapi beberapa kendala antarmuka (UI/UX) dan inkonsistensi integrasi data pada modul Arsip Surat dan modul Hasil Pengajuan Massal:

1. **Breadcrumb Mengganggu di Arsip Surat**: Pada halaman Arsip Surat, terdapat elemen navigasi remah roti (*breadcrumb*) bertuliskan `Home / Arsip Surat` di atas judul utama, yang tidak sesuai dengan desain acuan Figma dan membuang ruang vertikal antarmuka.
2. **Tab 'Menunggu TTD' dan Kartu Metrik Kosong**: Dokumen yang sedang berada dalam proses penandatanganan oleh pejabat (berstatus `waiting_signature`) tidak muncul di tab *Menunggu TTD* maupun pada kartu metrik ringkasan, padahal dokumen tersebut nyata tersimpan di basis data dan membutuhkan visibilitas pengawasan oleh Staff TU.
3. **Sidebar Kanan (Drawer) Memuat Data Palsu/Hardcode**: Panel rincian surat sisi kanan menampilkan nama pemeriksa, pemohon, dan rantai pengesahan fiktif yang di-hardcode (*Intan Permata*, *Nadia Putri*, *Ir. Hendra Wijaya*, *Dr. Budi Santoso*), bukan data transaksional yang sebenarnya berasal dari tahapan persetujuan dan riwayat penandatanganan dokumen terkait.
4. **Tombol Unduh Hanya Memunculkan Pesan Peringatan**: Tombol unduh dokumen pada tabel arsip serta tombol *Unduh Dokumen Sah* di dalam drawer hanya menampilkan *alert dialog dummy* (`alert('Mengunduh berkas...')`) tanpa mengunduh berkas PDF resmi.
5. **UI Atas Tabel Hasil Pengajuan Massal Tidak Sesuai Desain Acuan**: Halaman hasil pengajuan massal menampilkan bilah judul ganda dan tiga kartu metrik statis yang tidak ada pada desain Figma, mengaburkan informasi status keberhasilan penerbitan dokumen massal.
6. **Tabel Hasil Pengajuan Massal Tidak Dapat Digeser Horizontal**: Rincian dokumen pada hasil pengajuan massal tidak memiliki kontainer gulir horizontal (*horizontal scrollable*), sehingga pada resolusi layar tertentu kolom-kolom tabel terpotong atau merusak tata letak halaman.
7. **Peringatan Berkas Dilewati Belum Terintegrasi**: Belum tersedianya komponen peringatan visual untuk berkas yang ditolak atau dilewati validasi saat pengajuan massal diproses.

## Solution

Sistem SIGNET melakukan pembaruan menyeluruh pada modul Arsip Surat dan Hasil Pengajuan Massal:

1. **Eliminasi Breadcrumb**: Menghapus seluruh elemen breadcrumb di atas judul Arsip Surat agar tata letak bersih dan presisi sesuai desain Figma.
2. **Ekspansi Cakupan Buku Besar Arsip**: Memperluas kueri proyeksi Buku Besar Arsip agar mencakup dokumen berstatus `waiting_signature`, sehingga tab *Menunggu TTD* dan kartu metrik ringkasan menyajikan jumlah dan daftar dokumen secara akurat dan dinamis.
3. **Integrasi Dinamis Panel Rantai Pengesahan**: Menghubungkan drawer sidebar kanan ke pemanggilan data asinkron (*AJAX*) yang merekonstruksi tahapan persetujuan nyata per dokumen dari rekaman persetujuan dokumen dan kredensial penandatanganan pejabat, terbebas sepenuhnya dari data statis tiruan.
4. **Aktivasi Pengunduhan Dokumen Sah**: Menghubungkan seluruh tombol unduh pada tabel dan drawer langsung ke layanan pengunduhan berkas fisik PDF resmi.
5. **Penyelarasan Kartu 'Submission Success'**: Mengganti bilah atas dan kartu metrik lama pada hasil pengajuan massal dengan komponen kartu tunggal penanda keberhasilan terbitan massal persis sesuai desain Figma (dilengkapi indikator sukses hijau, jumlah terbitan dinamis, keterangan alur, dan tombol navigasi antrean/pengajuan ulang).
6. **Kontainer Tabel Gulir Horizontal**: Membungkus tabel hasil pengajuan massal dalam kontainer responsif dengan batas lebar minimum dan penataan kolom standar (Kode Pengajuan, Pemohon, Jenis Dokumen, Posisi Saat Ini dengan chip pena, dan Status).
7. **Integrasi Komponen Peringatan Berkas Terlewat**: Menyediakan komponen peringatan berkas yang dilewati secara kondisional di bawah tabel apabila ditemukan berkas yang gagal divalidasi.

## User Stories

1. Sebagai Staff TU, saya tidak ingin melihat breadcrumb navigasi di atas judul "Arsip Surat", sehingga tampilan antarmuka lebih bersih dan rapi sesuai desain resmi.
2. Sebagai Staff TU, saya ingin melihat dokumen yang sedang menunggu tanda tangan pejabat pada tab "Menunggu TTD", sehingga saya dapat memantau status akhir dokumen yang belum rampung disahkan.
3. Sebagai Staff TU, saya ingin angka pada kartu metrik "MENUNGGU TTD" di bagian atas arsip mencerminkan jumlah dokumen yang sedang menunggu tanda tangan di basis data secara nyata, sehingga statistik persuratan dapat dipercaya.
4. Sebagai Staff TU, saya ingin melihat angka pada kartu metrik "TOTAL SURAT", "BULAN INI", dan "DIBATALKAN" terhitung otomatis dari basis data, sehingga rekapitulasi data selalu akurat.
5. Sebagai Staff TU, saya ingin mengklik baris tabel arsip atau tombol mata untuk membuka panel drawer sisi kanan secara cepat tanpa reload halaman penuh, sehingga pengalaman navigasi terasa lancar.
6. Sebagai Staff TU, saya ingin data perihal, nama pemohon, NIM/NIP, prodi, dan kelas/semester di dalam drawer sisi kanan terisi sesuai identitas pemilik dokumen sebenarnya dari basis data, sehingga saya tidak melihat data contoh buatan.
7. Sebagai Staff TU, saya ingin melihat nama Staff TU yang memeriksa kelayakan berkas awal tercantum pada rincian drawer, sehingga akuntabilitas pemeriksaan awal terdokumentasi.
8. Sebagai Staff TU, saya ingin melihat tanggal dan keterangan sistem saat nomor surat resmi dialokasikan pada drawer, sehingga kronologi penomoran legal surat jelas teridentifikasi.
9. Sebagai Staff TU, saya ingin melihat nama berkas asli dan ukuran berkas aktual di dalam drawer, sehingga saya mengetahui rincian file fisik yang tersimpan di sistem.
10. Sebagai Staff TU, saya ingin bagian "Rantai Pengesahan" di dalam drawer menampilkan urutan langkah persetujuan riil yang dilalui dokumen (Diajukan -> Verifikasi TU -> Verifikator/Kaprodi -> Penandatangan/Kajur -> Selesai/Batal), sehingga saya dapat melacak posisi dan riwayat persetujuan dokumen secara transparan.
11. Sebagai Staff TU, saya ingin melihat nama pejabat yang menyetujui, catatan keputusan, serta tanggal dan waktu persetujuan pada setiap langkah rantai pengesahan, sehingga jejak audit persetujuan terekam detail.
12. Sebagai Staff TU, saya ingin dokumen riwayat lama yang belum memiliki rekaman langkah terpisah tetap menampilkan alur rekonstruksi yang valid dari data tanda tangan digital pejabat, sehingga tidak pernah ada nama fiktif yang muncul di sistem.
13. Sebagai Staff TU, saya ingin jika membuka dokumen yang berstatus "Dibatalkan", drawer otomatis menampilkan kotak alasan pembatalan lengkap dengan nama pembatal dan tanggal pembatalan sesuai desain Figma, sehingga alasan kegagalan surat dapat ditelusuri.
14. Sebagai Staff TU, saya ingin tombol ikon unduh pada baris tabel arsip langsung mengunduh berkas fisik PDF resmi ke komputer saya tanpa alert box, sehingga pengarsipan fisik/lokal dapat segera dilakukan.
15. Sebagai Staff TU, saya ingin tombol "Unduh Dokumen Sah" pada bagian bawah drawer berfungsi mengunduh dokumen resmi bertanda tangan digital, sehingga saya bisa memeriksa hasil cetak digital surat.
16. Sebagai Staff TU, saya ingin tombol "Verifikasi Dokumen" di drawer mengarahkan ke layanan verifikasi keabsahan publik dengan nomor surat yang otomatis terisi, sehingga validasi kode QR/legalitas dapat diuji seketika.
17. Sebagai Staff TU, saya ingin tombol "Salin Nomor" di drawer dapat menyalin nomor surat ke clipboard dengan notifikasi toast visual yang halus, sehingga mempermudah pekerjaan administrasi saya.
18. Sebagai Staff TU, saya ingin filter Tahun, Jenis Dokumen, Program Studi, dan kolom Pencarian di halaman arsip bekerja secara terintegrasi untuk menyaring data tabel dan memperbarui hitungan kartu metrik, sehingga pencarian surat lama menjadi cepat dan mudah.
19. Sebagai Staff TU, saya ingin melihat tampilan atas halaman hasil pengajuan massal berupa kartu "Submission success" dengan indikator centang hijau dan tombol "Lihat di Antrean" serta "Ajukan Massal Lagi" persis sesuai desain Figma, sehingga informasi penerbitan massal tersaji lugas tanpa kartu metrik yang berlebihan.
20. Sebagai Staff TU, saya ingin tabel rincian dokumen pada hasil pengajuan massal dapat digeser secara horizontal jika kolom melebihi lebar layar, sehingga data pemohon dan posisi penandatanganan tidak terpotong.
21. Sebagai Staff TU, saya ingin kolom pada tabel hasil pengajuan massal menyajikan data Kode Pengajuan, Pemohon, Jenis Dokumen, Posisi Saat Ini (dengan chip ikon pena target penandatangan), dan Status persetujuan, sehingga hasil pembuatan batch surat mudah dipahami.
22. Sebagai Staff TU, saya ingin melihat kartu peringatan khusus di bawah tabel hasil pengajuan massal jika ada berkas yang gagal/dilewati selama proses pengunggahan massal, sehingga saya mengetahui berkas mana yang perlu diperbaiki.

## Implementation Decisions

### 1. Perluasan Proyeksi Basis Data Buku Besar Arsip
- Kueri proyeksi transaksional Buku Besar Arsip diperluas klausul penyaringannya agar mencakup dokumen transaksi dengan status persetujuan akhir (`waiting_signature`), di samping dokumen yang telah sah (`signed`) dan dibatalkan (`rejected`, `withdrawn`).
- Seluruh kolom proyeksi mempertahankan skema terpadu mencakup nomor surat resmi, kode pengajuan unik, tanggal alokasi nomor, perihal, data pemohon kemahasiswaan/kepegawaian, program studi, status siklus dokumen, dan penandatangan digital.
- Penyesuaian ini diselaraskan pada definisi kamus istilah domain (`GLOSSARY.md`) dan catatan keputusan arsitektur sistem (`ADR 0008`).

### 2. Rekonstruksi Kronologi Rantai Pengesahan pada Pelayanan Detail Arsip
- Modul layanan arsip menyediakan rekonstruksi kronologis rantai pengesahan secara adaptif:
  - Untuk dokumen dengan rekaman tahapan persetujuan terstruktur: membaca urutan langkah, sebutan peran pejabat, aksi verifikasi atau tanda tangan, status persetujuan, catatan telaah, dan waktu persetujuan.
  - Untuk dokumen riwayat lama tanpa rekaman tahapan terpisah: mengagregasi data pengajuan pemohon, verifikasi tata usaha, dan data penandatangan resmi dari tabel tanda tangan digital instansi.
- Detail profil mahasiswa dilengkapi dengan penggabungan data kelas rombongan belajar dan semester aktif pemohon.
- Data dikirimkan melalui kontrak API JSON terdedikasi untuk konsumsi tampilan antarmuka laci geser (*drawer*).

### 3. Re-arsitektur Komponen Antarmuka Arsip Surat
- Penghapusan elemen navigasi breadcrumb di atas judul halaman utama arsip surat.
- Penggantian logika drawer statis dengan pemanggilan asinkron yang memuat kerangka memuat (*skeleton loading*) ringan saat data sedang ditarik dari server.
- Pengikatan tautan unduh berkas secara langsung ke rute pengunduhan dokumen resmi institusi pada tabel dan bilah tindakan drawer.
- Penyesuaian dinamis tombol tindakan drawer berdasarkan status dokumen: dokumen berstatus menunggu tanda tangan mengarahkan ke pratinjau draf tanpa nomor legal, sedangkan dokumen dibatalkan mengaktifkan kotak telaah alasan pembatalan.

### 4. Penyelarasan Desain Halaman Hasil Pengajuan Massal
- Tata letak atas tabel digantikan dengan kartu pemberitahuan keberhasilan (*Submission success card*) dengan ikon grafis centang, judul jumlah dokumen yang berhasil diproses, deskripsi pengalihan ke penandatangan, serta tombol aksi antrean dan pengajuan baru.
- Tabel dibungkus dalam kontainer beroverflow horizontal dengan aturan lebar minimum yang kokoh untuk mencegah pemotongan kolom.
- Kolom "Posisi Saat Ini" menyajikan chip visual penandatangan dengan ikon pena pejabat.
- Ditambahkan penampil bersyarat (*conditional component*) untuk berkas yang ditolak/dikeluarkan dari pengajuan massal.

## Testing Decisions

### 1. Karakteristik Pengujian Berkualitas
- Pengujian berfokus secara eksklusif pada perilaku eksternal sistem (*observable behavior*), bukan menguji detail implementasi internal atau variabel privat.
- Pengujian memastikan data yang disajikan oleh model, API, dan antarmuka terbebas dari teks tiruan statis (*mock string/names*).
- Pengujian memverifikasi kepatuhan visual tata letak terhadap struktur DOM yang dipersyaratkan oleh desain acuan (keberadaan kontainer gulir, ketiadaan breadcrumb, kesesuaian tautan pengunduhan).

### 2. Modul yang Diuji
- **Modul Model Proyeksi Arsip**: Memverifikasi penyaringan tab *Menunggu TTD*, perhitungan kartu statistik ringkasan dari basis data, serta rekonstruksi rantai pengesahan dokumen baru dan lama pada rincian dokumen.
- **Modul Pengendali & API Drawer Arsip**: Memverifikasi keluaran JSON drawer yang valid, memuat status dokumen, rincian mahasiswa, dan susunan kronologis tahapan persetujuan.
- **Rendering Antarmuka Arsip Surat**: Memverifikasi ketiadaan elemen breadcrumb, keberadaan tautan unduh fungsional, dan ketiadaan fungsi alert dialog dummy.
- **Rendering Antarmuka Hasil Pengajuan Massal**: Memverifikasi keberadaan komponen kartu keberhasilan penerbitan, ketiadaan 3 kartu metrik lama, dan keberadaan kontainer tabel gulir horizontal.

### 3. Prior Art dalam Repositori
- Struktur pengujian mengadopsi pola pengujian unit dan rendering view yang sudah mapan pada repositori, seperti yang diterapkan pada pengujian antrean staf dan pengujian beranda staf terdahulu.

## Out of Scope

1. Mengubah alur bisnis pengajuan dokumen tunggal di sisi mahasiswa atau dosen.
2. Mengubah mekanisme pembangkitan kriptografi stempel dan kunci tanda tangan digital PDF.
3. Mengubah tata kelola akun master admin atau struktur jabatan struktural di luar relasi yang dikonsumsi oleh arsip dan pengajuan massal.

## Further Notes

Pembaruan ini menuntaskan utang teknis representasi data dummy pada modul tata usaha dan memastikan seluruh aliran persuratan dari pengajuan massal hingga pengarsipan jangka panjang saling terhubung secara konsisten di atas basis data operasional SIGNET.
