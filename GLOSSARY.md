# SIGNET

Sistem Informasi Generasi & Tanda Tangan Elektronik Terintegrasi untuk pengelolaan pengajuan, verifikasi, penandatanganan digital, dan pengarsipan surat akademik.

## Language

**Mahasiswa**:
Pengguna sistem berstatus peserta didik aktif yang berhak mengajukan permohonan surat akademik dan melakukan tanda tangan mandiri.
_Avoid_: Siswa, pemohon mahasiswa

**Dosen**:
Tenaga pendidik yang bernaung pada satu **Unit Akademik** tingkat jurusan sebagai homebase utama dan dapat memiliki **Afiliasi Mengajar** lintas jurusan, serta bertindak sebagai pemohon surat dinas, verifikator persetujuan (ACC), maupun pejabat penandatangan digital melalui **Jabatan Struktural** atau penugasan fungsional dinamis per dokumen.
_Avoid_: Pengajar, guru, pejabat (sebagai role akun), Dosen Pembimbing (sebagai peran penugasan sistem terpisah), dosen prodi

**Jabatan Struktural**:
Penugasan kepemimpinan akademik definitif atau pelaksana tugas (seperti Ketua Jurusan, Sekretaris Jurusan, atau Kepala Program Studi) yang diemban oleh seorang **Dosen** pada suatu **Unit Akademik** tingkat jurusan maupun program studi, terpisah dari unit homebase dosen.
_Avoid_: Role pejabat, posisi akun, jabatan teks bebas

**Afiliasi Mengajar**:
Keterhubungan **Dosen** pada satu **Unit Akademik** tingkat jurusan sebagai homebase utama serta nol atau lebih jurusan tambahan tempat ia menjalankan tugas pengajaran lintas jurusan.
_Avoid_: Homebase prodi, penugasan prodi dosen, multi-unit prodi

**Staff TU**:
Tenaga kependidikan pengelola tata usaha pada tingkat jurusan (termasuk bidang keuangan) atau program studi yang memeriksa kelayakan berkas awal dan mengelola administrasi persuratan.
_Avoid_: Admin, operator, staf administrasi

**Staff TU Jurusan**:
Tenaga kependidikan pengelola tata usaha pada tingkat jurusan yang berwenang memeriksa antrean berkas khusus dokumen tingkat jurusan, mengelola master **Jenis Dokumen** serta siklus hidup penuh **Template Dokumen** jurusan dan program studi di bawahnya, serta mengawasi **Buku Besar Arsip** dan layanan persuratan di bawah jurusan terkait. Dalam percakapan operasional sering diistilahkan sebagai "Admin Jurusan".
_Avoid_: Operator jurusan, admin jurusan (sebagai peran sistem)

**Staff TU Keuangan**:
Tenaga kependidikan pengelola tata usaha bidang keuangan pada tingkat jurusan yang bernaung pada **Unit Akademik** jurusan dengan lingkup pemeriksaan antrean dokumen tingkat jurusan tanpa kewenangan pengelolaan master **Jenis Dokumen** maupun mutasi **Template Dokumen**. Dalam kategori layanan operasional diistilahkan sebagai `Admin Keuangan`.
_Avoid_: Role keuangan (sebagai peran akun terpisah), operator keuangan

**Staff TU Program Studi**:
Tenaga kependidikan pengelola tata usaha pada tingkat program studi yang berwenang memeriksa antrean berkas khusus dokumen program studi miliknya, mengelola **Template Dokumen** program studi sendiri, serta turut menyunting dan memperbarui versi **Template Dokumen** bersama milik jurusan induk tanpa wewenang menghapus atau menonaktifkannya. Dalam percakapan operasional sering diistilahkan sebagai "Admin Prodi".
_Catatan Kompatibilitas_: Label `Admin Prodi` dan `Admin Jurusan` dipertahankan pada `approval_routes.role_label` (**Rute Persetujuan Default**) untuk kompatibilitas tampilan alur dan pengujian.
_Avoid_: Operator prodi, admin prodi (sebagai peran sistem)

**Master Admin**:
Pengguna sistem tingkat institusi dengan hak akses istimewa tertinggi untuk mengelola konfigurasi global, struktur unit kelembagaan, serta akun pengguna di seluruh sistem.
_Avoid_: Super admin, administrator, root, admin sistem


**Verifikator**:
Peran penugasan pada tahapan persetujuan dokumen yang diemban oleh Dosen untuk memeriksa dan menyetujui (ACC) draf surat sebelum ditandatangani.
_Avoid_: Pemeriksa berkas (khusus untuk Staff TU)

**Penandatangan**:
Peran penugasan pada tahapan akhir persetujuan dokumen yang diemban oleh Dosen atau Pejabat Struktural untuk mengesahkan surat dengan tanda tangan digital resmi.
_Avoid_: Signer, eksekutor tanda tangan

**Subjek Pemohon**:
Pihak berkepentingan yang namanya diwakili oleh dokumen resmi, mencakup Mahasiswa, Dosen, atau Unit Kelembagaan.
_Avoid_: Pemohon tunggal, target pemohon

**Pembuat Dokumen**:
Akun pengguna yang secara teknis menginput atau mengunggah draf pengajuan ke sistem, baik untuk dirinya sendiri atau atas nama pihak lain.
_Avoid_: Pengaju (jika bermakna ganda dengan subjek), uploader draf

**Unit Akademik**:
Satuan kerja struktural institusi (seperti jurusan atau program studi) yang menaungi civitas academica dan membatasi kewenangan administratif persuratan.
_Avoid_: Departemen, fakultas, divisi, prodi (sebagai istilah generik unit)


**Jenis Dokumen**:
Klasifikasi master surat resmi yang menentukan cakupan jalur pengajuan, template berkas, dan blueprint alur persetujuan standar.
_Avoid_: Tipe surat, kategori dokumen

**Template Dokumen**:
Berkas contoh surat baku milik suatu **Jenis Dokumen** yang disediakan dalam format **DOCX** dan **PDF** agar pemohon dapat memilih format paling nyaman untuk disunting (serta pratinjau langsung di peramban), sebelum hasil akhirnya diunggah sebagai PDF pada saat pengajuan.
_Avoid_: File master surat, contoh PDF tunggal, blangko mentah

**Rute Persetujuan Default**:
Rantai tahapan verifikasi dan penandatanganan standar yang diwariskan dari master Jenis Dokumen saat pengajuan baru dibuat.
_Avoid_: Template alur, workflow master

**Tahapan Persetujuan Dokumen**:
Rangkaian langkah verifikasi dan penandatanganan konkret pada suatu dokumen transaksi tertentu yang dapat disesuaikan per dokumen oleh Staff TU.
_Avoid_: Verification steps, antrean pejabat

**Usulan Alur**:
Rancangan urutan **Penandatangan** yang diajukan oleh **Mahasiswa** pada **Pengajuan Bebas Template** sebagai draf awal **Tahapan Persetujuan Dokumen** sebelum diperiksa dan ditetapkan oleh **Staff TU**.
_Avoid_: Custom route mahasiswa, draft alur, request alur

**Lingkup Pemeriksaan**:
Batasan kewenangan verifikasi draf dokumen oleh Staff TU yang ditentukan berdasarkan keterikatan unit akademik pemohon atau tujuan persuratan.
_Avoid_: Review scope, filter TU, batasan verifikasi, antrean lokal


**Kode Pengajuan**:
Pengenal alfanumerik unik yang diterbitkan untuk pelacakan alur persetujuan draf surat maupun sebagai kode identifikasi dan verifikasi pada dokumen **Tanda Tangan Mandiri**.
_Avoid_: Tracking number, submission code, kode registrasi

**Nomor Surat Resmi**:
Nomor urut legal instansi yang dialokasikan secara atomik per unit dan per tahun kalender ketika dokumen telah selesai disahkan.
_Avoid_: Nomor surat palsu, fallback number, draft number

**Kredensial Penandatanganan**:
Data otentikasi lapis kedua milik **Mahasiswa** atau **Dosen** berupa spesimen tanda tangan visual dan kode PIN keamanan 6 digit terenkripsi.
_Avoid_: TTD akun, PIN mahasiswa, PIN dosen

**Tanda Tangan Digital**:
Pengesahan berkas dokumen secara elektronik oleh pejabat penandatangan melalui alur persetujuan resmi institusi.
_Avoid_: Digital signature, stempel pejabat

**Tanda Tangan Mandiri**:
Pembubuhan tanda tangan langsung pada dokumen PDF pribadi oleh **Mahasiswa** atau **Dosen** tanpa melalui tahapan verifikasi pihak lain dan di luar arsip surat resmi institusi.
_Catatan Kompatibilitas_: Label navigasi dan judul antarmuka pengguna tetap mempertahankan teks `Tanda Tangan Sendiri` serta `Ditandatangani Sendiri` demi kesesuaian desain Figma, sedangkan model domain, dokumentasi arsitektur, dan pengujian menggunakan **Tanda Tangan Mandiri**.
_Avoid_: Self sign, tanda tangan sendiri (sebagai istilah domain)

**Verifikasi Dokumen**:
Layanan publik untuk menguji keaslian fisik maupun digital dokumen melalui pemindaian kode QR atau input kode pelacakan.
_Avoid_: Validasi berkas, cek keabsahan surat

**Kriteria Kelayakan Berkas Awal**:
Daftar periksa administratif wajib yang dievaluasi oleh Staff TU (mencakup kesesuaian format template baku institusi, validitas data pemohon, dan kelengkapan penanda tanda tangan/QR) sebelum dokumen dapat diteruskan ke tahapan persetujuan pejabat verifikator.
_Avoid_: Checklist verifikasi, verifikasi berkas

**Penanda Sistem**:
Token teks berformat khusus pada berkas dokumen yang menentukan titik penempatan otomatis tanda tangan, nomor surat resmi, atau kode QR verifikasi.
_Avoid_: Placeholder, tag template, variabel PDF

**Pengajuan Langsung ke Dosen**:
Jalur pengajuan dokumen dari Mahasiswa yang ditujukan langsung kepada Dosen pilihan tanpa melalui pemeriksaan awal Staff TU.
_Avoid_: Direct lecturer, jalur dosen langsung

**Pengajuan Bebas Template**:
Pengajuan berkas di luar daftar **Jenis Dokumen** bertemplate resmi (`SYS-LAINNYA`)—baik oleh **Mahasiswa** dengan **Usulan Alur** **Penandatangan** yang selalu melalui pemeriksaan awal **Staff TU**, maupun secara eksklusif oleh **Staff TU** saat memproses **Tiket Permintaan Dosen** bertipe `Lainnya`—yang mewajibkan penyematan **Penanda Sistem** tanda tangan bernomor.
_Avoid_: Dokumen lainnya, custom upload, bebas penanda

**Pengalihan ke Staff TU**:
Tindakan Dosen memindahkan pengajuan dari jalur Pengajuan Langsung ke Dosen ke antrean pemeriksaan Staff TU disertai catatan alasan agar diproses melalui alur resmi pejabat.
_Avoid_: Forward ke TU, oper ke TU, eskalasi TU


**Penolakan Dokumen**:
Keputusan **Staff TU**, **Verifikator**, atau **Penandatangan** pada setiap tahapan alur persetujuan (termasuk **Pengajuan Langsung ke Dosen**) untuk menghentikan pengajuan secara permanen dan final disertai alasan penolakan, tanpa opsi unggah ulang.
_Avoid_: Batal sementara, minta revisi, revisi dokumen

**Penarikan Dokumen**:
Tindakan pembatalan inisiatif pengajuan secara sepihak oleh **Staff TU** selaku **Pembuat Dokumen** sebelum seluruh tahapan persetujuan selesai, yang menghentikan alur proses berikutnya dan memindahkan berkas ke riwayat pengajuan ditarik.
_Avoid_: Cancel pengajuan, drop dokumen, void pengajuan

**Versi Berkas**:
Rekaman berkas fisik digital dari draf dokumen yang disimpan secara berurutan dan append-only pada setiap unggahan awal, perbaikan internal oleh **Staff TU** saat pemeriksaan awal, hingga berkas final bertanda tangan.
_Avoid_: File draft, riwayat file

**Tiket Permintaan Dosen**:
Permohonan pembuatan surat dinas atau kegiatan yang diajukan oleh **Dosen** kepada **Staff TU** sebelum draf dokumen resmi diterbitkan ke antrean alur persetujuan, dengan siklus status aktif (`baru`, `diproses`) dan final (`selesai`, `ditolak` oleh **Staff TU**, `dibatalkan` oleh **Dosen**).
_Avoid_: Permintaan surat, request tiket, pesan dosen

**Lampiran Permintaan Dosen**:
Berkas bukti pendukung (seperti Term of Reference/TOR, surat undangan, atau daftar peserta) yang disertakan Dosen pada tiket permohonan.
_Avoid_: Attachment dosen, berkas tambahan

**Buku Besar Arsip**:
Tampilan terintegrasi dari seluruh dokumen resmi institusi—mencakup dokumen yang telah disahkan (`signed`), dokumen yang sedang dalam antrean penandatanganan pejabat (`waiting_signature`), serta dokumen yang dibatalkan (`rejected`, `withdrawn`), tidak termasuk dokumen **Tanda Tangan Mandiri** maupun **Pengajuan Langsung ke Dosen** yang belum dialihkan ke **Staff TU**—beserta nomor surat, jejak persetujuan, dan kredensial penandatangannya.
_Avoid_: Tabel arsip fisik, tabel duplikat arsip, database arsip terpisah

**Log Audit**:
Rekam jejak kepatuhan digital yang bersifat append-only untuk mendokumentasikan setiap aksi pengguna dan mutasi status dokumen.
_Avoid_: History log, activity log

**Notifikasi**:
Pemberitahuan sistem in-app berbasis peristiwa yang dikirimkan ke lonceng antarmuka pengguna untuk memandu tindak lanjut alur dokumen.
_Avoid_: Pesan sistem, email alert

**Migrasi Skema**:
Proses pemindahan dan penyesuaian struktur data master dan data transaksional dari basis data lama ke rancangan basis data baru yang telah dinormalisasi.
_Avoid_: Import data, dump sql

**Entitas Mati**:
Tabel atau kolom basis data peninggalan skema awal yang tidak memiliki keterikatan fungsional atau tidak pernah diakses oleh logika aplikasi.
_Avoid_: Dead table, tabel sampah, unused schema
