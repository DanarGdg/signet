# 01: Resolusi Konflik Konfigurasi Koneksi Basis Data

**What to build:** Menghapus penanda konflik Git pada konfigurasi koneksi basis data dan mengunci target basis data ke `signet_db` sesuai lingkungan kerja aktif pengembang, sehingga koneksi PDO MySQL kembali pulih dan aplikasi web dapat berjalan tanpa kesalahan penguraian (*parse error*).

**Blocked by:** None (can start immediately)

**Status:** complete

## Acceptance Criteria

- [x] Penanda konflik (`<<<<<<<`, `=======`, `>>>>>>>`) pada konfigurasi basis data terhapus sepenuhnya.
- [x] Konfigurasi basis data secara eksplisit menggunakan nama basis data `signet_db`.
- [x] Singleton koneksi basis data dapat diinisialisasi tanpa menimbulkan *PDOException* atau galat sintaksis PHP.
- [x] Berkas konfigurasi ditandai selesai (*resolved*) dalam status pementasan (*staged*) Git.
