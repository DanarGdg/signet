# 02: Integrasi Data Dinamis & Eliminasi Mock Tanda Tangan Mandiri Mahasiswa (/self-sign)

**What to build:** Menghapus fallback array dokumen tiruan pada `App\Controllers\Mahasiswa\SelfSignController::index()`, menyajikan data dokumen tanda tangan mandiri nyata dari tabel `documents` milik mahasiswa aktif, menampilkan kondisi *empty state* yang sah jika mahasiswa belum menandatangani dokumen mandiri, mengambil tanggal pembaruan spesimen tanda tangan dan gambar spesimen langsung dari `user_signature_credentials`, serta memastikan tautan unduh dokumen dan verifikasi menggunakan nomor pelacakan dan berkas PDF nyata.

**Blocked by:** None (can start immediately)

**Status:** done

## Acceptance Criteria
- [x] Fallback mock array pada `SelfSignController.php` (4 dokumen tiruan seperti *Surat_Pernyataan_Kesanggupan.pdf*) dihapus 100%.
- [x] Jika mahasiswa belum memiliki dokumen mandiri, halaman `/self-sign` menampilkan kondisi *empty state* otentik ("Belum ada dokumen yang ditandatangani").
- [x] Jika mahasiswa sudah memiliki dokumen mandiri (seperti dokumen 11 pada data seed `signet_v2`), tabel menampilkan daftar dokumen nyata milik mahasiswa login beserta tanggal pengesahan yang benar.
- [x] Tautan unduh pada baris tabel mengunduh berkas PDF dokumen mandiri yang tersimpan di sistem, bukan placeholder fiktif.
- [x] Tautan tombol verifikasi pada baris tabel mengarahkan ke `/verification?code={tracking_number}` dengan nomor dokumen yang valid.
- [x] Kartu "Tanda Tangan Saya" menampilkan gambar spesimen aktif mahasiswa dari `user_signature_credentials.signature_image` atau placeholder belum diatur jika kosong.
- [x] Teks tanggal pembaruan spesimen tanda tangan pada view menampilkan tanggal nyata dari `user_signature_credentials.updated_at` (misal: "Diperbarui 17 Nov 2026"), bukan string statis *"Diperbarui 3 Sep 2026"*.
- [x] Menjalankan `php -l` pada `SelfSignController.php` dan `app/Views/mahasiswa/self-sign/index.php` bebas dari kesalahan sintaks.
