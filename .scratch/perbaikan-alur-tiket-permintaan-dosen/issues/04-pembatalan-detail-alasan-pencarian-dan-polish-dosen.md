# 04: Pembaruan Pembatalan (`dibatalkan`), Detail Alasan, Pencarian & Polish UI Sisi Dosen

**What to build:** Memperbarui pengalaman pemantauan **Tiket Permintaan Dosen** pada sisi **Dosen** (daftar, detail, dan pembatalan) sehingga pembatalan oleh **Dosen** tersimpan sebagai `dibatalkan`, penolakan oleh **Staff TU** tampil jelas sebagai `ditolak` (tidak lagi salah dilabeli *"Dibatalkan dosen"*), halaman daftar memiliki pencarian aktif, dan seluruh inkonsistensi stepper maupun elemen duplikat terselesaikan.

**Blocked by:** 01: Fondasi Ekspansi Status `permintaan_dosen` (`ditolak` & `dibatalkan`)

**Status:** done

- [x] Aksi batalkan tiket oleh **Dosen** (hanya diizinkan saat tiket berstatus `baru`) menyimpan status baru `dibatalkan` beserta alasan pembatalan dan menolak pembatalan jika tiket sudah bukan `baru`.
- [x] Halaman detail **Tiket Permintaan Dosen** sisi **Dosen** membedakan tampilan alasan secara akurat: tiket `ditolak` menampilkan kartu **Alasan Penolakan** dengan identitas **Staff TU** penolak (tidak lagi bertuliskan *"Dibatalkan dosen"*), sedangkan tiket `dibatalkan` menampilkan kartu **Alasan Pembatalan** oleh **Dosen** pemohon.
- [x] Halaman daftar **Tiket Permintaan Dosen** sisi **Dosen** menampilkan input pencarian aktif yang terhubung ke parameter `?search=` (mempertahankan tab aktif dan menampilkan kata kunci pencarian saat reload), serta tab/filter status memisahkan atau melabeli tiket `ditolak` dan `dibatalkan` secara jelas tanpa menggunakan istilah `Dialihkan`.
- [x] Stepper progres antara halaman daftar dan halaman detail sisi **Dosen** diselaraskan: pada status `diproses` tahap pemrosesan/penandatanganan aktif secara konsisten di kedua layar, dan pada tiket `selesai` yang dikirim langsung oleh **Staff TU** tanpa tanda tangan pejabat (`is_sent_without_official = 1`), teks langkah tidak lagi menuliskan *"Ditandatangani ..."* melainkan keterangan bahwa berkas dikirim langsung oleh **Staff TU**.
- [x] Fallback nama hardcoded `'Nadia Putri'` pada halaman detail **Dosen** dihapus (diganti label generik berbasis unit penangan bila belum ada staff penangan), dan tombol ikon gerigi (*Pengaturan Dokumen*) duplikat yang mengarah ke URL detail yang sama pada kartu tiket `selesai` dihapus.
- [x] Pengujian integrasi melalui boundary controller **Dosen** memverifikasi transisi pembatalan ke `dibatalkan`, pembedaan tampilan detail `ditolak` vs `dibatalkan`, fungsi pencarian pada halaman daftar, teks stepper jalur kirim langsung, serta ketiadaan `'Nadia Putri'` dan tombol duplikat pada HTML yang dirender.
