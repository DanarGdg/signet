# Perbaikan Antrean Dokumen & Telaah Verifikasi Staff TU

Status: ready-for-agent

## Problem Statement

Pengguna dengan peran Staff TU mengalami kendala pengalaman pengguna (UI/UX) dan inkonsistensi data yang signifikan pada halaman antrean dokumen (`/staff/queue/*`) dan halaman telaah verifikasi (`/staff/queue/verify/{id}` atau `/staff/queue/detail/{id}`):

1. **Tombol Versi Perbaikan v2 Membingungkan**: Tombol "Perbaikan Anda (v2) (Belum ada)" tetap tampak interaktif padahal draf perbaikan kedua belum pernah diunggah.
2. **Ukuran Berkas Di-hardcode**: Informasi ukuran file di panel pratinjau tertulis statis `48 KB` dalam nama berkas buatan (`template-...docx`), alih-alih menampilkan ukuran nyata berkas PDF yang diajukan pemohon.
3. **Checklist Verifikasi Tidak Berfungsi (Pasif/Mubazir)**: Tiga butir checklist verifikasi selalu tercentang otomatis tanpa mewajibkan pemeriksaan, dan jika tidak dicentang sekalipun, tombol untuk meneruskan surat tetap dapat diklik bebas tanpa hambatan maupun integrasi dengan alasan penolakan/revisi.
4. **Modal Ubah Alur Dokumen Sangat Laggy**: Pembukaan dan manipulasi alur persetujuan pada modal ubah alur dokumen terasa lambat dan patah-patah (drop FPS drastis), mengganggu produktivitas Staff TU saat menyusun rantai persetujuan.
5. **Nama Jenis Dokumen Tertukar dengan Perihal**: Informasi jenis dokumen menampilkan teks perihal/keperluan surat (misal: "testestest") bukan nama klasifikasi master jenis dokumen aslinya ("Surat Keterangan Mahasiswa Aktif").
6. **Pilihan Posisi Alur Masih Hardcode**: Pilihan posisi pada modal ubah alur di-hardcode dalam array script dan tidak mencerminkan data master posisi struktural instansi.
7. **Kehilangan Langkah "Dosen Pembimbing" pada Tabel Antrean**: Pada tabel antrean dokumen berjalan (`/staff/queue/in-progress`), kolom Alur hanya menampilkan rute kaku `Periksa → Kaprodi → Kajur`, sehingga tahapan verifikasi Dosen Pembimbing yang tercatat pada basis data tidak tampak pada tabel antrean.
8. **Kode Hardcode di Seluruh Lingkup Antrean Staff TU**: Banyak komponen antrean dokumen masih bergantung pada data tiruan/hardcode alih-alih membaca langsung dari basis data.

## Solution

Sistem SIGNET memperbarui antarmuka dan backend antrean Staff TU secara menyeluruh:

1. **Nonaktifkan Tab Versi Berkas yang Belum Ada**: Tombol tab "Perbaikan Anda (v2)" dinonaktifkan secara tegas (`disabled`, kursor `not-allowed`, visual redup) bila riwayat versi perbaikan kedua belum tersedia.
2. **Ukuran Berkas Dinamis & Akurat**: Menampilkan ukuran berkas riil dari riwayat versi berkas (diformat otomatis ke KB/MB) dan nama berkas asli dari penyimpanan.
3. **Kriteria Kelayakan Berkas Awal yang Interaktif & Mengikat**: Menjadikan checklist kelayakan berkas awal sebagai prasyarat wajib sebelum tombol "Teruskan" aktif; serta mengotomasi pengisian alasan penolakan/revisi saat kriteria kelayakan tidak terpenuhi.
4. **Eliminasi Lag Modal Ubah Alur**: Menghilangkan efek blur berat di atas iframe berkas, mengisolasi interaksi iframe saat modal terbuka, dan mengoptimalkan render modal agar responsif 60 FPS.
5. **Pemisahan Tegas Jenis Dokumen dan Perihal**: Menampilkan nama resmi Jenis Dokumen dari master data kelembagaan secara konsisten terpisah dari perihal surat.
6. **Integrasi Dropdown Posisi dengan Basis Data**: Membaca daftar posisi struktural (Kajur, Sekretaris Jurusan, Kaprodi) dan penugasan fungsional (Dosen Pembimbing) langsung dari tabel basis data, dengan otomatisasi pemetaan pejabat definitif.
7. **Dinamisasi Kolom Alur Tabel Antrean**: Menampilkan seluruh tahapan alur riil dokumen dari basis data secara dinamis pada tabel antrean, sehingga tahapan seperti Dosen Pembimbing tampil proporsional sesuai urutan persetujuan.
8. **Penghapusan Total Kode Hardcode**: Menghubungkan seluruh penyajian data antrean Staff TU ke query basis data yang terisolasi dan konsisten.

## User Stories

1. Sebagai Staff TU, saya ingin tombol tab versi berkas kedua berada dalam kondisi nonaktif (disabled) saat belum ada perbaikan yang diunggah, sehingga saya tidak bingung mengira ada berkas revisi yang bisa dilihat.
2. Sebagai Staff TU, saya ingin melihat ukuran berkas aktual dari dokumen yang diajukan dalam satuan KB atau MB, sehingga saya mengetahui bobot fisik berkas secara akurat tanpa data palsu.
3. Sebagai Staff TU, saya ingin nama berkas yang tercantum di bilah atas pratinjau sesuai dengan nama berkas PDF yang diajukan pemohon, sehingga informasi berkas valid dan dapat dipercaya.
4. Sebagai Staff TU, saya ingin mengevaluasi tiga kriteria kelayakan berkas awal (format template baku, validitas data pemohon, dan kelengkapan penanda sistem), sehingga surat yang diteruskan terjamin kualitas administrasinya.
5. Sebagai Staff TU, saya ingin tombol "Teruskan Dokumen" terkunci (disabled) hingga seluruh kriteria kelayakan awal dicentang, sehingga saya tidak secara tidak sengaja meneruskan dokumen yang belum saya periksa.
6. Sebagai Staff TU, saya ingin jika ada kriteria kelayakan berkas yang tidak terpenuhi dan saya menekan tombol tolak/revisi, alasan penolakan pada formulir otomatis terisi dengan poin kriteria yang gagal, sehingga saya tidak perlu mengetik alasan berulang kali secara manual.
7. Sebagai Staff TU, saya ingin modal ubah alur dokumen dapat dibuka dan digeser langkah-langkahnya secara lancar tanpa lag atau patah-patah di atas pratinjau dokumen, sehingga penyesuaian alur berjalan cepat dan nyaman.
8. Sebagai Staff TU, saya ingin label "Jenis Dokumen" pada rincian berkas menampilkan nama resmi master surat (misalnya "Surat Keterangan Mahasiswa Aktif"), sehingga klasifikasi surat jelas terlihat.
9. Sebagai Staff TU, saya ingin label "Perihal" tetap menyajikan isi permohonan spesifik pemohon (misalnya keperluan surat), sehingga informasi jenis surat dan perihal surat tidak saling tertukar atau tertimpa.
10. Sebagai Staff TU, saya ingin pilihan posisi verifikator pada modal ubah alur bersumber dari tabel posisi basis data jurusan dan program studi yang aktif, sehingga data posisi selalu mutakhir.
11. Sebagai Staff TU, saya ingin saat saya memilih posisi struktural seperti Kaprodi atau Kajur pada modal ubah alur, sistem otomatis mengisi nama pejabat definitif yang menjabat posisi tersebut, sehingga saya tidak perlu mencari nama pejabat secara manual.
12. Sebagai Staff TU, saya ingin saat saya memilih peran penugasan fungsional seperti Dosen Pembimbing pada modal ubah alur, sistem mengizinkan saya memilih dosen terkait dari daftar seluruh dosen aktif, sehingga alur persetujuan skripsi/tugas akhir dapat diarahkan ke pembimbing yang tepat.
13. Sebagai Staff TU, saya ingin kolom "Alur" pada tabel dokumen antrean berjalan (`/staff/queue/in-progress`) menampilkan seluruh rangkaian langkah persetujuan dokumen konkret dari basis data, sehingga saya dapat melihat tahapan Dosen Pembimbing yang ada di antara Kaprodi dan Kajur.
14. Sebagai Staff TU, saya ingin status langkah persetujuan pada kolom Alur di tabel memiliki indikator visual yang jelas (selesai, sedang aktif, atau menunggu), sehingga progres dokumen dapat dipahami dalam satu pandangan cepat.
15. Sebagai Staff TU, saya ingin pencarian instan dan filter jenis dokumen pada tabel antrean tetap merender alur dinamis yang akurat melalui respons API JSON, sehingga hasil pencarian tidak kembali ke data alur hardcode.

## Implementation Decisions

### 1. Arsitektur Antrean Dokumen & Eager Loading Rantai Persetujuan
- Modul model dokumen antrean staf diperluas untuk memuat (*eager load*) tahapan persetujuan konkret dari tabel tahapan persetujuan dokumen (`document_approval_steps`) yang terurut berdasarkan urutan langkah (`step_order`).
- Hasil kueri antrean menyediakan koleksi langkah persetujuan pada setiap entitas dokumen, mencakup urutan langkah, label peran, tipe aksi (`verify` atau `sign`), status langkah (`approved`, `active`, atau `pending`), serta nama verifikator/penandatangan.
- Format representasi langkah ini dikonsumsi secara seragam baik oleh rendering server-side tabel maupun oleh endpoint API antrean staf untuk konsumsi peramban dinamis.

### 2. Eliminasi GPU Bottleneck pada Lapisan Modal
- Kelas pembungkus backdrop modal antrean staf diubah: aturan CSS `backdrop-filter: blur(...)` ditiadakan seluruhnya dan digantikan dengan latar belakang semi-transparan pekat berkontras tinggi (`rgba(15, 23, 42, 0.65)`).
- Ditambahkan penonaktifan penangkapan pointer (`pointer-events: none`) pada kontainer iframe dokumen selama modal berada dalam kondisi aktif untuk mencegah beban compositing GPU peramban.
- Animasi pembukaan modal diisolasi pada transisi opasitas tanpa manipulasi transformasi skala berat di atas permukaan rendering kanvas PDF.

### 3. Pemisahan Metadata Jenis Dokumen dan Subjek Perihal
- Kontroller antrean telaah memisahkan secara tegas objek relasi master Jenis Dokumen (`document_types`) dari atribut transaksional judul dokumen (`title`) dan perihal (`subject`).
- Komponen tampilan informasi pengajuan mengikat label "Jenis dokumen" secara eksklusif ke atribut nama master jenis dokumen, dan mengikat label "Perihal" ke atribut perihal/judul transaksi.

### 4. Validasi Kriteria Kelayakan Berkas Awal (Checklist Gateway)
- Komponen telaah berkas mengimplementasikan perilaku kontrol tombol:
  - Tombol aksi teruskan dokumen diikat ke status centang ketiga butir kriteria kelayakan berkas awal.
  - Apabila salah satu butir tidak terpenuhi, tombol teruskan dinonaktifkan, dan sistem menyiapkan ringkasan kriteria yang gagal sebagai draf teks pada alasan pengembalian/revisi dokumen.
  - Catatan evaluasi kelayakan berkas awal disimpan ke dalam atribut catatan keputusan tahapan staf saat dokumen diteruskan ke verifikator berikutnya.

### 5. Integrasi Master Posisi Struktural & Penugasan Fungsional
- Kontroller telaah mengambil daftar posisi aktif dari tabel posisi kelembagaan (`positions`) yang berelasi dengan unit akademik terkait, dilengkapi data dosen definitif yang bertugas.
- Pembangun alur interaktif pada modal ubah alur mengonsumsi data posisi ini:
  - Pemilihan posisi struktural (Kajur, Sekretaris Jurusan, Kaprodi) mengunci verifikator ke pejabat definitif terkait.
  - Pemilihan peran fungsional institusional (seperti Dosen Pembimbing) membuka pilihan verifikator ke seluruh daftar dosen aktif.

### 6. Resolusi Ukuran Berkas Bertingkat (Robust Fallback)
- Ukuran berkas diproses secara bertingkat:
  1. Membaca ukuran numerik dari versi berkas aktif (`document_versions.file_size`).
  2. Jika kosong atau bernilai nol, membaca ukuran fisik berkas pada direktori penyimpanan server.
  3. Mengonversi nilai bita menjadi teks representatif (KB bila di bawah 1 MB, MB dengan satu desimal bila di atas atau sama dengan 1 MB).

## Testing Decisions

- **Filosofi Pengujian**: Menguji perilaku eksternal sistem pada tingkat batas tertinggi (*highest seam*), memverifikasi bahwa respons HTTP, struktur data yang dikirimkan, dan dokumen HTML yang dirender mencerminkan data dinamis dari basis data tanpa kebocoran data hardcode.
- **Seam Pengujian**:
  1. *Model Integration Seam*: Menguji fungsi pembacaan antrean staf bahwa setiap baris dokumen mengembalikan struktur rantai tahapan persetujuan riil dan informasi berkas yang valid.
  2. *View Render Seam*: Menguji komponen tabel antrean dan halaman telaah verifikasi bahwa teks "Dosen Pembimbing" muncul pada kolom Alur dokumen #263, label Jenis Dokumen merender master surat resmi, tombol versi v2 memiliki atribut `disabled`, dan aturan CSS backdrop modal tidak memuat `backdrop-filter: blur`.
  3. *Smoke Route Seam*: Menjalankan uji jalur HTTP menyeluruh memastikan seluruh rute antrean staf (`/staff/queue/*`, `/staff/queue/verify/{id}`) merespons dengan status 200 OK.
- **Prior Art**: Mengikuti pola pengujian yang sudah ada pada rangkaian uji `tests/Unit/StaffDashboardTest.php` dan `bin/smoke-test.php`.

## Out of Scope

- Perubahan hak akses atau otorisasi role pengguna di luar peran Staff TU.
- Pengubahan skema tabel migrasi atau pembuatan tabel basis data baru (seluruh fungsionalitas memanfaatkan skema yang telah ternormalisasi pada `signet_v2`).
- Fitur penandatanganan digital atau sertifikasi kriptografi berkas (lingkup verifikator/penandatangan).
- Pengubahan alur pada peran Mahasiswa atau Dosen di luar konsumsi status dokumen yang dihasilkan oleh aksi Staff TU.

## Further Notes

- Kriteria Kelayakan Berkas Awal telah diselaraskan dengan definisi pada `GLOSSARY.md` sebagai instrumen gerbang administratif milik Staff TU, terpisah dari proses ACC yang menjadi wewenang Dosen Verifikator.
- Rute antrean dokumen pada `/staff/queue/verify/{id}` dan `/staff/queue/detail/{id}` berbagi kontroller dan komponen rendering yang sama, sehingga perubahan ini otomatis berlaku seragam pada kedua endpoint tersebut.
