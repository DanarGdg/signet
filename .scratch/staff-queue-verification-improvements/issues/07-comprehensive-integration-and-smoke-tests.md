# 07: Uji Integrasi Menyeluruh & Verifikasi Bebas Hardcode

**What to build:**
Suite pengujian otomatis integrasi tingkat tinggi (`tests/Unit/StaffQueueTest.php`) dan verifikasi jalur HTTP penuh yang memvalidasi seluruh fungsionalitas antrean Staff TU secara end-to-end tanpa kebocoran data tiruan/hardcode. Menguji keterbacaan alur Dosen Pembimbing pada dokumen #263, validitas jenis dokumen vs perihal, penonaktifan tab v2, kalkulasi dinamis ukuran berkas, ketiadaan filter CSS blur, serta respons HTTP 200 OK pada seluruh rute antrean dan telaah staf.

**Blocked by:** 01: Eliminasi Lag Modal Ubah Alur & Isolasi Iframe Pratinjau, 02: Resolusi Ukuran Berkas Dinamis & Penonaktifan Tab Versi v2 Kosong, 03: Pemisahan Metadata Jenis Dokumen dari Perihal pada Halaman Telaah, 04: Integrasi Dropdown Posisi & Pejabat Definitif pada Modal Ubah Alur, 05: Alur Dinamis Tabel Antrean Dokumen (`/staff/queue/*`), 06: Kriteria Kelayakan Berkas Awal (Checklist Gateway) & Otomasi Draf Penolakan

**Status:** completed

- [x] File pengujian integrasi `tests/Unit/StaffQueueTest.php` dibuat dan mengeksekusi pengujian model, render view antrean, dan telaah verifikasi.
- [x] Pengujian memverifikasi kolom ALUR pada tabel antrean merender tahapan "Dosen Pembimbing" untuk dokumen transaksi #263.
- [x] Pengujian memverifikasi baris Jenis Dokumen menampilkan nama master jenis dokumen ("Surat Keterangan Mahasiswa Aktif") dan bukan perihal "testestest".
- [x] Pengujian memverifikasi tombol v2 memiliki atribut `disabled` saat versi kedua belum ada.
- [x] Pengujian memverifikasi informasi ukuran berkas diformat secara dinamis dan tidak ada lagi teks `48 KB` hardcode.
- [x] Pengujian memverifikasi CSS `.staff-modal-backdrop` bersih dari `backdrop-filter: blur(3px)`.
- [x] Seluruh pengujian lolos 100% dan uji jalur smoke test HTTP mengembalikan status 200 OK.
