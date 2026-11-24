# 01: Normalisasi Penanda Konflik Whitespace Master Data & Pengujian

**What to build:** Membersihkan penanda konflik Git pada seluruh berkas pendukung master data kelembagaan, model pengguna, antarmuka JavaScript admin pengguna, dan berkas uji otentikasi. Penataan dilakukan dengan menghapus penanda konflik dan mempertahankan tepat satu baris kosong pemisah yang konsisten sesuai standar PSR-12 tanpa mengubah logika, deklarasi variabel, maupun kontrol alur kode.

**Blocked by:** None (can start immediately)

**Status:** done

## Acceptance Criteria

- [x] Penanda konflik git pada modul master Unit Akademik dibersihkan dengan mempertahankan pemisah satu baris kosong sebelum deklarasi method penambahan program studi.
- [x] Penanda konflik git pada modul Pengguna dibersihkan pada bagian persistensi mahasiswa dan deklarasi validasi keunikan profil.
- [x] Penanda konflik git pada skrip antarmuka admin pengguna dibersihkan tanpa mengganggu binding event filter jurusan dan program studi.
- [x] Penanda konflik git pada berkas uji otentikasi dan pengguna dibersihkan sehingga syntax PHP valid dan dapat dievaluasi oleh test runner.
- [x] Seluruh berkas yang dinormalisasi bersih dari penanda `<<<<<<<`, `=======`, dan `>>>>>>>`.
