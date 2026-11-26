# 04: Penegakan Integritas Berkas Fisik dan Penghapusan Fallback Berkas Dummy

**What to build:** Mewajibkan berkas unggahan nyata pada proses administrasi berkas serta menghapus seluruh mekanisme pembuatan berkas dummy dan fallback berkas contoh/pratinjau HTML mock dari controller dan model, sambil tetap melayani berkas seeder apabila jalurnya memang tersimpan eksplisit pada kolom basis data dan ada di penyimpanan.

**Blocked by:** 01 (Pembersihan Kode Mati, Pintasan Pengujian UI, dan Penegakan Sesi Autentikasi)

**Status:** done

- [x] Pembuatan templat surat baru, unggah versi templat baru, dan pengiriman hasil **Tiket Permintaan Dosen** tanpa merujuk dokumen resmi yang sudah ada wajib menyertakan unggahan berkas fisik nyata dan menolak input kosong dengan pesan validasi yang jelas (tidak lagi menulis berkas placeholder ke disk).
- [x] Seluruh endpoint pratinjau dan unduhan berkas (antrean **Staff TU**, katalog/versi templat, hasil **Tiket Permintaan Dosen**, dokumen **Mahasiswa**, pratinjau/tindakan **Dosen**, serta **Tanda Tangan Mandiri**) tidak lagi menyubstitusi berkas contoh maupun merender pratinjau HTML mock ketika berkas fisik tidak ditemukan di penyimpanan; ketiadaan berkas menghasilkan respons HTTP 404 atau pesan error yang jujur.
- [x] Dokumen atau lampiran dari data seeder yang secara eksplisit menyimpan path berkas contoh valid di kolom basis data tetap dapat dibuka, diunduh, dan dipratinjau selama berkas fisiknya tersedia di penyimpanan.
- [x] Pengujian unit memverifikasi penolakan unggahan kosong, respons error/404 untuk berkas hilang, serta kelancaran akses berkas dengan path basis data yang sah.
