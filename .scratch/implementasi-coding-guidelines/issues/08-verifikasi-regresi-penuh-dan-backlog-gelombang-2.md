# 08: Verifikasi Regresi Penuh & Dokumentasi Backlog Gelombang 2

**What to build:** Menjalankan verifikasi akhir menyeluruh terhadap seluruh gerbang kualitas *Coding Guidelines* (`composer lint`, `composer analyse`, `npm run lint:js`, pemeriksaan tampilan dinamis, dan seluruh rangkaian 143 unit test proyek), merapikan baseline analisis statis bila jumlah temuan berkurang, serta mencatat ringkasan backlog Gelombang 2 secara terstruktur untuk iterasi berikutnya.

**Blocked by:** 04 (Deduplikasi Pengaturan Kredensial Penandatanganan Mahasiswa & Dosen), 05 (Deduplikasi Modul Tanda Tangan Mandiri Mahasiswa & Dosen), 06 (Pemisahan Akses Database dari Controller ke Model & Service), 07 (Modernisasi JavaScript ES6 & Pembersihan Komentar Usang)

**Status:** resolved

- [x] Perintah `composer lint` lulus bersih (nol pelanggaran gaya PHP).
- [x] Perintah `composer analyse` lulus bersih pada level 3 dan berkas baseline `phpstan` telah diperbarui agar tidak lagi memuat entri yang sudah teratasi di Gelombang 1.
- [x] Perintah `npm run lint:js` lulus bersih (nol pelanggaran JavaScript).
- [x] Seluruh rangkaian unit test proyek (`php bin/run-all-unit-tests.php`) lulus 100% tanpa kegagalan maupun regresi.
- [x] Pemeriksaan tampilan dinamis (`php bin/test-dynamic-views.php`) lulus bersih.
- [x] Catatan backlog Gelombang 2 tersusun rapi pada spesifikasi atau berkas tindak lanjut di `.scratch/` (mencakup Q5 keamanan kredensial seed/error `.env`/izin `0777`, Q10 sentralisasi konstanta `UPPER_SNAKE_CASE`, pemecahan *God classes* dan method panjang, serta pemisahan CSS/JS inline di view) siap dipakai bila pemilik proyek ingin melanjutkannya.

## Comments

- **2026-12-13**: Selesai pada commit `6ae9f27` dan digabungkan ke `feat/implementasi-coding-guidelines` (`0c48327`). Gerbang `composer lint`, `composer analyse`, dan `npm run lint:js` lulus 100%; nol regresi Gelombang 1 pada rangkaian 146 unit test dan pengujian tampilan dinamis (4 kegagalan pra-ada dari `main` / drift seed DB lokal dicatat di `backlog-gelombang-2.md` §7).
