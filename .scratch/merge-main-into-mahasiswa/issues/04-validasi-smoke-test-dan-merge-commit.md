# 04: Validasi Rute Lintas Peran dan Pengesahan Merge Commit Lokal

**What to build:** Memvalidasi seluruh rute HTTP GET untuk seluruh peran pengguna menggunakan runner uji asap (*smoke test*) untuk menjamin tidak adanya galat regresi, kemudian meresmikan *merge commit* pada branch `mahasiswa` di repositori Git lokal dengan kondisi *working tree* bersih tanpa melakukan *push* ke remote.

**Blocked by:** 01 (Resolusi Konflik Konfigurasi Koneksi Basis Data), 02 (Migrasi dan Penyelarasan Panjang Kolom Kelas Mahasiswa), 03 (Pembakuan Entitas Domain Baru dan Pencatatan ADR-0010)

**Status:** complete

## Acceptance Criteria

- [x] Seluruh rute pada skrip uji asap (`bin/smoke-test.php`) mengembalikan status HTTP 200 atau 302 untuk peran Mahasiswa, Dosen, Staff TU, dan publik/tamu.
- [x] Seluruh berkas perubahan (termasuk berkas konfigurasi, glosarium, dan ADR) telah dimasukkan ke dalam staging Git (`git add`).
- [x] *Merge commit* berhasil dibuat dengan pesan ringkas yang deskriptif.
- [x] Pemeriksaan `git status` menyatakan *working tree clean* dan berada pada branch `mahasiswa`.
- [x] Tidak ada eksekusi perintah `git push` ke repositori remote (`origin/mahasiswa`).
