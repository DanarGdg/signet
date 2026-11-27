# 02: Penghapusan sample_template.pdf dan Migrasi Fixture Unit Test ke Template Resmi

**What to build:** Memigrasikan seluruh unit test dan dokumen panduan pengujian yang masih memakai atau menguji string jalur `sample_template.pdf` agar menunjuk ke berkas PDF template resmi di direktori penyimpanan template, lalu menghapus berkas fisik `sample_template.pdf` dari aset publik sehingga tidak ada lagi ketergantungan terhadap berkas contoh lawas tersebut di seluruh repositori.

**Blocked by:** 01: Penyelarasan Seeder Dasar dan Pengujian ke Template Resmi serta Tahapan Lengkap

**Status:** ready-for-agent

- [ ] Berkas fisik `sample_template.pdf` di aset publik telah dihapus.
- [ ] Seluruh unit test yang sebelumnya menyisipkan atau menguji jalur `sample_template.pdf` (termasuk pengujian integritas berkas fisik, otorisasi pratinjau staf, cakupan dokumen global staf jurusan, integrasi tanda tangan mandiri, serta tiket otorisasi dan cakupan Master Admin) diperbarui untuk menggunakan jalur berkas PDF nyata di penyimpanan template.
- [ ] Dokumen panduan pengujian dan catatan terkait yang masih mereferensikan `sample_template.pdf` sebagai contoh unggahan/pratinjau diperbarui ke berkas PDF template resmi di penyimpanan template.
- [ ] Penelusuran di seluruh kode aplikasi, seeder, dan folder pengujian memastikan tidak ada lagi referensi ke `sample_template.pdf` yang menyebabkan gagal muat atau 404 (kecuali assertion negatif yang memang melarang penggunaan fallback tersebut jika dipertahankan).
- [ ] Seluruh unit test yang terdampak serta runner unit test terpadu lulus tanpa kegagalan berkas hilang.
