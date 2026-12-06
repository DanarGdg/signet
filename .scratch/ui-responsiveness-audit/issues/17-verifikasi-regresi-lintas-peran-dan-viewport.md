# 17: Verifikasi Regresi Lintas Peran, Audit Viewport Peramban, dan Uji Asap Penuh

**What to build:** Menjalankan verifikasi menyeluruh lintas seluruh peran (**Publik/Guest**, **Mahasiswa**, **Dosen**, **Staff TU**, **Master Admin**) dan seluruh rentang viewport target (`320px`, `360px`, `576px`, `768px`, `992px`, `1200px`, `1440px`) untuk memastikan tidak ada luapan horizontal halaman, semua interaksi sentuh dan navigasi seluler berfungsi, tampilan desktop Figma terjaga, dan seluruh rangkaian pengujian otomatis lulus.

**Blocked by:** 03: Autentikasi, Halaman Galat, Tata Letak Publik, dan Verifikasi Dokumen Responsif, 05: Wizard 3-Tahap Tanda Tangan Mandiri Responsif (Mahasiswa & Dosen), 06: Pengaturan Kredensial Penandatanganan dan Perlindungan Kanvas Tanda Tangan, 07: Portal Mahasiswa — Beranda, Katalog & Detail Template, dan Pratinjau Fallback A4, 08: Portal Mahasiswa — Ajukan Dokumen dan Dokumen Saya (Semua Tab, Modal Revisi, dan Detail), 09: Portal Dosen — Beranda, Perlu Tindakan, dan Riwayat Responsif, 10: Portal Dosen — Alur Minta Surat (Daftar, Formulir, dan Detail) Responsif, 11: Staff TU Operasional — Beranda dan Antrean Dokumen (Daftar, Detail, Modal, dan Sticky Bar), 12: Staff TU Operasional — Ajukan Dokumen, Pengajuan Saya, dan Pengajuan Masal Responsif, 13: Staff TU Administrasi — Buku Besar Arsip (Drawer) dan Log Audit Responsif, 14: Staff TU Administrasi — Tiket Permintaan Dosen (Daftar, Detail, dan Modal) Responsif, 15: Staff TU Administrasi — Jenis Dokumen (Route Builder) dan Template Surat (Versi) Responsif, 16: Portal Master Admin (Beranda, Unit Akademik, Pengguna, dan Log Audit) Responsif

**Status:** ready-for-agent

- [ ] Seluruh rangkaian pengujian unit aplikasi dan pengujian rute HTTP lintas peran (termasuk tamu pada **Verifikasi Dokumen**) lulus 100% tanpa kegagalan atau peringatan baru.
- [ ] Pemeriksaan peramban pada viewport `320px`, `360px`, `576px`, `768px`, `992px`, `1200px`, dan `1440px` di seluruh rute utama setiap peran memastikan `document.documentElement.scrollWidth <= window.innerWidth` (nol luapan horizontal tingkat halaman).
- [ ] Verifikasi interaktif pada layar ponsel memastikan laci *sidebar* + *backdrop* + kunci gulir, popover **Notifikasi**, modal 6-digit **PIN**, laci **Buku Besar Arsip**, bilah aksi bawah lengket, dan keutuhan goresan kanvas tanda tangan saat *resize* bekerja tanpa cacat.
- [ ] Pemeriksaan visual pada `1440px` memastikan tata letak desktop Figma di seluruh peran tetap utuh tanpa regresi.

## Comments

### Hasil Code Review
- **Status Review:** **PENDING / BLOCKED BY REVISIONS**
- **Context:** Tiket ini belum dijalankan karena tiket `06` dan `09` masih memiliki perubahan belum ter-commit di working tree dan tiket `01`–`03`, `05`, `07`–`16` memerlukan revisi hasil code review (termasuk perbaikan 8 file test responsif agar kompatibel dengan `bin/run-all-unit-tests.php`, perbaikan selector CSS mati, serta penambahan bilah PDF `Buka / Unduh`).
- **How to Fix:** Setelah seluruh revisi pada tiket `01`–`16` selesai dan di-commit (dan layanan PostgreSQL lokal aktif), jalankan `php bin/run-all-unit-tests.php`, `php bin/smoke-test.php`, `php bin/test-dynamic-views.php`, serta audit browser pada viewport `320px`, `360px`, `576px`, `768px`, `992px`, `1200px`, dan `1440px`, lalu catat hasilnya sebelum menandai tiket ini `done`.
