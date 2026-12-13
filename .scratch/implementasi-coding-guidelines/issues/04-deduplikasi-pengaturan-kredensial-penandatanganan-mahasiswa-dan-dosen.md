# 04: Deduplikasi Pengaturan Kredensial Penandatanganan Mahasiswa & Dosen

**What to build:** Menghilangkan duplikasi kode controller dan tampilan pada halaman Pengaturan **Kredensial Penandatanganan** (pengelolaan PIN keamanan 6 digit dan spesimen tanda tangan visual) antara peran **Mahasiswa** dan **Dosen** dengan mengekstrak logika aksi dan partial tampilan bersama yang diparameterisasi per peran, tanpa mengubah URL rute, perilaku validasi, maupun tampilan antarmuka.

**Blocked by:** 03 (Auto-Fix Formatting PHP Profil K&R Seluruh Codebase)

**Status:** resolved

- [x] Logika bersama pada pengaturan PIN keamanan 6 digit dan pengelolaan spesimen tanda tangan untuk **Mahasiswa** dan **Dosen** berada pada satu komponen layanan atau controller dasar bersama, bukan disalin dua kali.
- [x] Tampilan halaman pengaturan PIN dan pengaturan spesimen tanda tangan milik **Mahasiswa** dan **Dosen** menggunakan partial tampilan bersama yang menerima parameter konteks peran (judul, rute aksi, tautan navigasi, dan teks bantuan).
- [x] Seluruh URL rute pengaturan **Mahasiswa** dan **Dosen** beserta kontrak respons (redirect, pesan flash, dan respons JSON bila ada) tetap identik dengan perilaku sebelumnya.
- [x] Tidak ada perubahan pada kompatibilitas verifikasi PIN seed (Q5 dilewati) dan tidak ada perubahan tampilan visual terhadap desain eksisting.
- [x] Pengujian unit terarah terkait autentikasi, pengaturan akun, dan **Kredensial Penandatanganan** lulus melalui `php bin/run-single-test.php` (tambahkan pengujian regresi bila ada perilaku pengaturan peran yang belum teruji).
- [x] `composer lint` dan `composer analyse` lulus bersih tanpa pelanggaran baru.

## Comments

- **2026-12-13**: Selesai pada commit `e9379c7` dan digabungkan ke `feat/implementasi-coding-guidelines` (`898eb3a`); deduplikasi pengecekan CSRF (`hash_equals`) pada `BaseSigningCredentialSettingsController` dirapikan pada `d4f9bed` (`02fd98f`).
