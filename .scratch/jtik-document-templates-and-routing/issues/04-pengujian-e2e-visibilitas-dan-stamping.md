# 04: Pengujian End-to-End Scoping Visibilitas Template dan Alur Penandatanganan

**What to build:** Menyusun dan menjalankan suite pengujian otomatis end-to-end yang menguji secara komprehensif seluruh aspek perilaku eksternal sistem: validasi scoping visibilitas template dokumen mahasiswa per-prodi, keberhasilan pengunduhan berkas fisik PDF nyata tanpa fallback teks, ekstraksi penanda placeholder oleh parser sistem, serta simulasi eksekusi alur persetujuan default hingga pembubuhan stempel digital tanda tangan dan kode QR.

**Blocked by:** 03: Konfigurasi Master Jenis Dokumen, Template Dokumen, dan Rute Persetujuan di Seeder

**Status:** ready-for-agent

- [ ] Pengujian kueri visibilitas membuktikan Mahasiswa TI hanya menerima template Magang TI dan template bersama JTIK, serta tidak menerima template Magang TMD/TMJ/RKS/TKJ
- [ ] Pengujian kueri visibilitas membuktikan Mahasiswa TMD/TMJ/RKS/TKJ masing-masing hanya menerima template magang prodinya sendiri
- [ ] Pengujian endpoint download memastikan seluruh 10 template menghasilkan file stream PDF fisik asli (bukan file fallback .txt)
- [ ] Pengujian modul penanda memverifikasi `ACC-TA` memuat 3 penanda (`{{ttd_saya}}`, `{{ttd_dosen}}`, `{{qr_verifikasi}}`) dan `SP-MAGANG` memuat 4 penanda
- [ ] Pengujian workflow membuktikan alur pengajuan dokumen baru mengadopsi blueprint default dengan Kaprodi dan Kajur sebagai penandatangan sah
- [ ] Seluruh skenario pengujian baru dan regresi eksisting lulus (*green*)
