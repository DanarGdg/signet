# 04: Pembaruan Pembatalan (`dibatalkan`), Detail Alasan, Pencarian & Polish UI Sisi Dosen

**What to build:** Memperbarui pengalaman pemantauan **Tiket Permintaan Dosen** pada sisi **Dosen** (daftar, detail, dan pembatalan) sehingga pembatalan oleh **Dosen** tersimpan sebagai `dibatalkan`, penolakan oleh **Staff TU** tampil jelas sebagai `ditolak` (tidak lagi salah dilabeli *"Dibatalkan dosen"*), halaman daftar memiliki pencarian aktif, dan seluruh inkonsistensi stepper maupun elemen duplikat terselesaikan.

**Blocked by:** 01: Fondasi Ekspansi Status `permintaan_dosen` (`ditolak` & `dibatalkan`)

**Status:** done

- [x] Aksi batalkan tiket oleh **Dosen** (hanya diizinkan saat tiket berstatus `baru`) menyimpan status baru `dibatalkan` beserta alasan pembatalan dan menolak pembatalan jika tiket sudah bukan `baru`.
- [x] Halaman detail **Tiket Permintaan Dosen** sisi **Dosen** membedakan tampilan alasan secara akurat: tiket `ditolak` menampilkan kartu **Alasan Penolakan** dengan identitas **Staff TU** penolak (tidak lagi bertuliskan *"Dibatalkan dosen"*), sedangkan tiket `dibatalkan` menampilkan kartu **Alasan Pembatalan** oleh **Dosen** pemohon.
- [x] Halaman daftar **Tiket Permintaan Dosen** sisi **Dosen** menampilkan input pencarian aktif yang terhubung ke parameter `?search=` dan menyaring berdasarkan **judul (`title`), keperluan (`purpose`), penerima (`target_recipient`), dan kode tiket (`request_code`)** (mempertahankan tab aktif dan menampilkan kata kunci pencarian saat reload), serta tab/filter status memisahkan atau melabeli tiket `ditolak` dan `dibatalkan` secara jelas tanpa menggunakan istilah `Dialihkan`.
- [x] Stepper progres antara halaman daftar dan halaman detail sisi **Dosen** diselaraskan: pada status `diproses` tahap pemrosesan/penandatanganan aktif secara konsisten di kedua layar, dan pada tiket `selesai` yang dikirim langsung oleh **Staff TU** tanpa tanda tangan pejabat (`is_sent_without_official = 1`), teks langkah tidak lagi menuliskan *"Ditandatangani ..."* melainkan keterangan bahwa berkas dikirim langsung oleh **Staff TU**.
- [x] Fallback nama hardcoded `'Nadia Putri'` pada halaman detail **Dosen** dihapus (diganti label generik berbasis unit penangan bila belum ada staff penangan), dan tombol ikon gerigi (*Pengaturan Dokumen*) duplikat yang mengarah ke URL detail yang sama pada kartu tiket `selesai` dihapus.
- [x] Halaman daftar dan detail sisi **Dosen** menyeragamkan seluruh format tanggal/bulan ke Bahasa Indonesia (`format_indo_date()`), mengganti slug enum mentah (`pejabat`, `langsung_dosen`, `tanda_tangan_mandiri`) dengan label domain manusiawi, dan menyembunyikan hitung mundur (`X hari lagi/lalu`) pada tiket berstatus final (`selesai`, `ditolak`, `dibatalkan`).
- [x] Pengujian integrasi melalui boundary controller **Dosen** memverifikasi seluruh perbaikan revisi di atas (pencarian berdasarkan `purpose` dan `target_recipient`, tanggal Bahasa Indonesia, ketiadaan slug enum mentah, serta ketiadaan countdown pada tiket final) via `php bin/run-single-test.php` hanya pada test sisi **Dosen** terkait.

## Comments

### Code Review Revision Required (2026-12-12)
- **[Spec — Missing #1: Pencarian belum mencakup `purpose` & `target_recipient`]**
  - Di `app/Models/PermintaanDosen.php` (`getListByRequester()`, baris ~657–662), kueri pencarian hanya mencocokkan `pd.title` dan `pd.request_code`. Tambahkan `pd.purpose` dan `pd.target_recipient` (`ILIKE`).
  - Di `app/Views/dosen/minta-surat/index.php` (baris ~79), perbarui placeholder pencarian dari `"Cari judul atau kode..."` menjadi `"Cari judul, keperluan, penerima, atau kode..."`.
- **[Spec — Missing #2: Format tanggal/bulan bahasa Inggris di detail Dosen]**
  - Di `app/Views/dosen/minta-surat/detail.php` (baris ~14, 50, 146, 155, 300, 347, 349, 351, 353, 578, 587), ganti seluruh pemanggilan `date('j M Y', ...)` / `date('j F Y', ...)` dengan `format_indo_date(...)` (atau helper tanggal Indonesia yang ada) agar tidak ada bulan bahasa Inggris (`May`, `Aug`, `Oct`, `Dec`, dst.).
- **[Spec — Missing #3: Slug enum mentah kategori tampil di view Dosen]**
  - Di `app/Views/dosen/minta-surat/index.php` (baris ~168, 234) dan `app/Views/dosen/minta-surat/detail.php` (baris ~120), `document_type_category` dirender mentah (`pejabat`, `langsung_dosen`, `tanda_tangan_mandiri`). Petakan ke label manusiawi (mis. `'pejabat' => 'Alur Pejabat'`, `'langsung_dosen' => 'Langsung ke Dosen'`, `'tanda_tangan_mandiri' => 'Tanda Tangan Mandiri'`, konsisten dengan pemetaan pada detail **Staff TU**).
- **[Spec — Missing #4: Countdown tenggat masih tampil pada tiket final di detail Dosen]**
  - Di `app/Controllers/Dosen/MintaSuratController.php` (`detail()`, baris ~381–391), `$relativeDaysText` dihitung tanpa mengecek status final sehingga `dosen/minta-surat/detail.php` (baris ~157) tetap menampilkan `X hari lagi/lalu` pada tiket `selesai`, `ditolak`, dan `dibatalkan`. Kosongkan/sembunyikan `$relativeDaysText` ketika `PermintaanDosen::isFinalStatus(...)` bernilai `true`.
- **Verifikasi terfokus:** Jalankan `php bin/run-single-test.php tests/Unit/DosenMintaSuratCancelDetailSearchPolishTest.php`.
