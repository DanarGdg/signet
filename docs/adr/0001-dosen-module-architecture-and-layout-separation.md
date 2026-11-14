# Pemisahan Arsitektur Modul Dosen dan Navigasi Khusus

Di lingkungan aplikasi Signet, pengguna dengan peran Dosen (`penandatangan` dan `verifikator`) memiliki tanggung jawab ganda: sebagai pemohon surat dinas kedinasan kepada Staff TU (*Minta Surat*) dan sebagai otoritas pengesahan dokumen sivitas akademika (*Riwayat Tindakan Dokumen*).

Kami memutuskan untuk mengisolasi modul Dosen ke dalam:
1. Namespace controller khusus `App\Controllers\Dosen\...` dengan prefix rute `/dosen/...`.
2. Struktur view terisolasi di `app/Views/dosen/` dan layout `app/Views/layouts/dosen.php`.
3. Komponen navigasi dedicated `app/Views/components/sidebar-dosen.php` yang merefleksikan arsitektur kanvas Figma "DOSEN" (Beranda, Perlu Tindakan [Tanda Tangan, ACC], Tanda Tangan Sendiri, Minta Surat, Riwayat, Verifikasi Dokumen, Pengaturan).

Keputusan ini diambil agar antarmuka dan hak akses dosen tidak bercampur dengan rute mahasiswa (`/my-documents`, `/submissions`) maupun antrean Staff TU (`/staff/...`), serta memudahkan pemeliharaan independen bagi pengembang modul dosen.
