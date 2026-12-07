# 05: Pratinjau & Unduh Dokumen Bertanda Tangan Parsial di Seluruh Halaman Detail

**What to build:** Menyelaraskan pratinjau dan unduhan dokumen multi-penandatangan di seluruh halaman detail (**Dosen**, **Mahasiswa**, dan **Staff TU**) sehingga setelah penandatangan pertama membubuhkan **Tanda Tangan Digital**, berkas PDF bertanda tangan parsial langsung tampil dan terunduh secara default (konsisten dengan modal pratinjau tanda tangan) tanpa menambah baris baru di tabel **Versi Berkas**, sembari menyediakan opsi bawaan **`Dokumen Terkini (Tanda Tangan Parsial)`** pada pemilih versi agar pengguna tetap dapat membandingkan versi draf sebelumnya.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Pada portal **Dosen** (halaman detail penindakan), pratinjau `iframe` dan tautan unduh bawaan memuat berkas aktif dokumen terkini (tanpa memaksa parameter `?v=`), sehingga penandatangan kedua langsung melihat tanda tangan penandatangan pertama pada pratinjau halaman detail.
- [x] Pada portal **Mahasiswa** (halaman detail dokumen saya), pratinjau `iframe` dan tombol unduh bawaan memuat berkas aktif dokumen terkini (tanpa memaksa parameter `version=`), sehingga **Mahasiswa** langsung melihat dan dapat mengunduh dokumen bertanda tangan parsial saat menunggu penandatangan berikutnya.
- [x] Pada portal **Staff TU** (halaman detail antrean/arsip serta pengajuan saya), pratinjau `iframe` dan tombol unduh bawaan memuat berkas aktif dokumen terkini (tanpa memaksa parameter `?v=`), sehingga seluruh peran melihat kondisi dokumen yang seragam.
- [x] Ketika dokumen berada pada kondisi bertanda tangan parsial (belum berstatus `signed`, sudah memiliki minimal satu **Tanda Tangan Digital** tersimpan, dan berkas aktif berbeda dari versi draf terakhir), dropdown **Versi Berkas** pada ketiga portal (**Dosen**, **Mahasiswa**, **Staff TU**) tampil otomatis (meskipun hanya ada 1 versi draf) dengan opsi pertama terpilih berlabel **`Dokumen Terkini (Tanda Tangan Parsial)`**, diikuti daftar versi historis (`Versi 1`, `Versi 2`, dst.).
- [x] Memilih versi historis tertentu (`?v=N` atau `version=N`) dari dropdown **Versi Berkas** tetap menampilkan dan mengunduh berkas versi draf historis yang diminta secara akurat di ketiga portal.
- [x] Proses penandatanganan tahap antara (*intermediate signing*) tetap tidak menambahkan baris baru pada tabel **Versi Berkas** (baris final tetap hanya dibuat saat pengesahan akhir).
- [x] Pengujian integrasi skenario dokumen 2 penandatangan (setelah Penandatangan #1 menandatangani) memverifikasi respons pratinjau/unduh bawaan, pratinjau versi historis, stabilitas tabel **Versi Berkas**, dan tampilan opsi dropdown di ketiga portal serta lulus seluruhnya.
