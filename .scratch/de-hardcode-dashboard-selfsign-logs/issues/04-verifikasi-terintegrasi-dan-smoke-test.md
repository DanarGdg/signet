# 04: Verifikasi Terintegrasi & Pengujian Smoke Test Bebas Data Hardcoded

**What to build:** Membangun skrip pengujian terintegrasi otomatis untuk memverifikasi bahwa ketiga halaman (`/staff/dashboard`, `/self-sign`, `/staff/logs`) merespons HTTP 200 OK dengan data dinamis nyata dari basis data `signet_v2`, memastikan tidak ada satu pun string tiruan hardcoded yang bocor ke respons HTML, memverifikasi korelasi data antara antarmuka dan basis data, serta menyediakan petunjuk verifikasi manual penjelajahan klik pengguna.

**Blocked by:** 01: Integrasi Data Dinamis & Eliminasi Mock Beranda Staff TU (/staff/dashboard), 02: Integrasi Data Dinamis & Eliminasi Mock Tanda Tangan Mandiri Mahasiswa (/self-sign), 03: Integrasi Data Dinamis & Eliminasi Mock Riwayat dan Log Staff TU (/staff/logs)

**Status:** done

## Acceptance Criteria
- [x] Skrip pengujian otomatis (misal `bin/test-dynamic-views.php` atau ekstensi `bin/smoke-test.php`) berhasil dieksekusi tanpa error.
- [x] Endpoint `GET /staff/dashboard` mengembalikan HTTP 200 dan lulus uji nihil string fiktif (*"Bagas Wicaksono"*, NIM tiruan, dsb.).
- [x] Endpoint `GET /self-sign` mengembalikan HTTP 200 dan lulus uji nihil string fiktif (*"Surat_Pernyataan_Kesanggupan.pdf"*, *"Diperbarui 3 Sep 2026"*, dsb.).
- [x] Endpoint `GET /staff/logs` untuk seluruh 4 tab (`?tab=aktivitas`, `?tab=alur`, `?tab=dosen`, `?tab=pengaturan`) mengembalikan HTTP 200 dan lulus uji nihil nama fiktif (*"Nadia Putri"*, *"Kaylay"*, *"Rudi Hartono"*).
- [x] Memastikan dokumen nyata (seperti dokumen antrean staf dan dokumen 11 tanda tangan mandiri) ter-render secara faktual pada tabel respons.
- [x] Seluruh suite `php bin/test-workflow.php` tetap lolos 100% (10/10 PASS).
- [x] Dokumen panduan langkah verifikasi klik manual dengan akun staf (`stafftu@politeknik.ac.id`) dan mahasiswa (`mahasiswa@politeknik.ac.id`) terdokumentasikan.

