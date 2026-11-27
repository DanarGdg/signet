# 04: Validasi Penanda Template Berbasis Pemindaian DOCX pada Jenis Dokumen

**What to build:** Memperbaiki validasi ketidakcocokan penanda template (`Penanda tidak cocok`) pada formulir tambah dan ubah **Jenis Dokumen** agar peringatan tidak muncul sebelum berkas template tersedia dan tidak hilang secara palsu ketika tombol tambah langkah ditekan. Mengimplementasikan endpoint pemindaian berkas `.docx` menggunakan ekstraktor XML Word sehingga validasi memeriksa penanda aktual dari berkas template yang diunggah (atau template aktif tersimpan pada halaman edit) terhadap langkah `Tanda Tangan` yang dikonfigurasi.

**Blocked by:** 03: Penyatuan Editor Langkah Alur Default dan Persistensi Rute Persetujuan

**Status:** done

- [x] Pada halaman tambah **Jenis Dokumen**, kolom `PENANDA TEMPLATE` tidak lagi terisi otomatis `{{nomor_surat}},{{ttd_kajur}}` sebelum ada template dan banner `Penanda tidak cocok` tersembunyi secara default.
- [x] Endpoint validasi template `.docx` memindai konten XML berkas Word yang diunggah dan mengembalikan daftar penanda sistem aktual yang ditemukan (misalnya `{{nomor_surat}}`, `{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{qr_verifikasi}}`).
- [x] Mengklik `+ Tambah Langkah` sebelum mengunggah template (atau tanpa penanda aktif) tidak memicu ataupun menyembunyikan peringatan mismatch secara palsu; peringatan mismatch hanya dievaluasi saat ada penanda aktual dari template yang diunggah/tersimpan atau isian manual penanda, lalu dibandingkan dengan langkah `Tanda Tangan` pada alur.
- [x] Validasi sisi server saat simpan/ubah mengekstrak penanda `.docx` secara akurat melalui ekstraktor XML Word (bukan pembacaan byte mentah ZIP) dan menolak jika terdapat penanda `{{ttd_*}}` tanpa langkah `Tanda Tangan` jabatan terkait.
- [x] Pengujian endpoint validasi `.docx`, guard JS/controller, dan ketidaksesuaian penanda lolos.
