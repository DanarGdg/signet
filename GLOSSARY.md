# Signet

Sistem Informasi Manajemen Tanda Tangan Elektronik dan Pengesahan Dokumen Akademik di lingkungan perguruan tinggi.

## Language

### Aktor & Identitas

**Dosen**:
Tenaga pendidik atau pejabat struktural akademik yang bertindak sebagai pemohon surat dinas, verifikator pengesahan, atau penandatangan dokumen.
_Avoid_: User, pengajar, staf pengajar

**Staff TU**:
Tenaga kependidikan tata usaha pada level program studi atau jurusan yang memproses antrean dokumen, mengelola draf surat, dan memverifikasi kelengkapan administrasi.
_Avoid_: Admin, pegawai, operator

**Mahasiswa**:
Sivitas akademika yang mengajukan permohonan tanda tangan dokumen akademik atau menandatangani dokumen mandiri.
_Avoid_: Pemohon umum, siswa, user

### Modul Dosen

**Permintaan Surat**:
Pengajuan kebutuhan surat kedinasan atau akademik dari dosen kepada Staff TU (Prodi/Jurusan) untuk dibuatkan draf, diberi nomor, dan diteruskan hingga penandatanganan resmi.
_Avoid_: Request surat, tiket surat, permohonan surat biasa

**Daftar Permintaan Dosen**:
Antrean dan tabel status permintaan surat yang diajukan oleh dosen, dikelompokkan berdasarkan fase tindak lanjut (Baru, Diproses, Selesai, Ditolak).
_Avoid_: List surat, riwayat pengajuan

**Riwayat Tindakan Dokumen**:
Arsip catatan audit perorangan dosen yang merekam seluruh tindakan otorisasi (tanda tangan elektronik, persetujuan/ACC, penolakan, atau pengalihan rute) terhadap dokumen sivitas akademika.
_Avoid_: History dokumen, log aktivitas, dokumen saya

**Tindakan Saya**:
Status tindakan otorisasi yang dilakukan dosen pada dokumen (Tanda Tangan, ACC, Tolak, Alihkan).
_Avoid_: Status dokumen, approval status

**Usulan Penandatangan**:
Rekomendasi atau preferensi pihak pejabat yang disarankan dosen untuk menandatangani surat dinas yang diminta.
_Avoid_: Signer target, calon penandatangan

**Admin Penanganan**:
Unit tata usaha target (Admin Prodi atau Admin Jurusan) yang bertanggung jawab memproses pembuatan dan penerbitan draf surat dinas dosen.
_Avoid_: Bagian TU, penerima request
