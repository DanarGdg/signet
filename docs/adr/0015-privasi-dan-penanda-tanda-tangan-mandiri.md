---
status: accepted
---

# Isolasi Privasi Dokumen Tanda Tangan Mandiri dan Penanda Opsional QR Verifikasi

> **Pembaruan (ADR-0016):** Token penanda tanda tangan `{{ttd_saya}}` pada keputusan ini dibakukan menjadi `{{ttd}}` melalui [ADR-0016](./0016-penanda-tanda-tangan-bernomor-dan-peran-dosen-generik.md). Isolasi privasi berkas, pengecualian dari **Buku Besar Arsip**, sifat opsional `{{qr_verifikasi}}`, dan penolakan *fallback* sudut tetap berlaku.

Menetapkan bahwa dokumen **Tanda Tangan Mandiri** bersifat privat bagi penandatangannya—dikecualikan dari **Buku Besar Arsip**, disimpan di luar direktori publik web, dan hanya dapat diakses atau diunduh oleh pemiliknya—serta hanya mewajibkan **Penanda Sistem** `{{ttd_saya}}` sementara `{{qr_verifikasi}}` bersifat opsional tanpa mode *fallback* sudut halaman.

## Context

Berdasarkan ADR-0005, dokumen **Tanda Tangan Mandiri** disimpan dalam tabel transaksional `documents` dan `signatures` agar keaslian berkasnya dapat diuji secara terpadu melalui layanan **Verifikasi Dokumen** publik (`/verification`). Namun implementasi sebelumnya menimbulkan tiga masalah batas domain dan keamanan:

1. Proyeksi view `v_buku_besar_arsip` (ADR-0008) menyertakan seluruh baris `documents` berstatus `signed` tanpa mengecualikan `route_type = 'tanda_tangan_mandiri'`, sehingga dokumen pribadi **Mahasiswa** dan **Dosen** muncul pada **Buku Besar Arsip** **Staff TU** lengkap dengan *fallback* nama pemeriksa awal yang keliru.
2. Berkas hasil **Tanda Tangan Mandiri** disimpan pada direktori statis publik (`public/storage/uploads/documents/`), endpoint unduhan mengizinkan akses oleh **Staff TU** se-unit dan **Master Admin**, serta parameter `?step=3&code=MND-...` memuat berkas tanpa memverifikasi kepemilikan.
3. Berbeda dengan **Pengajuan Bebas Template** pada ADR-0013 yang hanya mewajibkan penanda tanda tangan dan menjadikan `{{qr_verifikasi}}` opsional, alur **Tanda Tangan Mandiri** sebelumnya mewajibkan kedua penanda sekaligus namun masih menyisakan kode serta tampilan *fallback* penempelan otomatis di sudut halaman.

## Decision

1. **Pengecualian dari Buku Besar Arsip dan Pembatasan Hak Unduh Eksklusif Pemilik**:
   Proyeksi `v_buku_besar_arsip` secara eksplisit mengecualikan dokumen ber-`route_type = 'tanda_tangan_mandiri'`. Berkas PDF draf maupun hasil akhir disimpan di luar direktori publik (`storage/uploads/documents/`) dan hanya disajikan melalui endpoint streaming terautentikasi apabila `documents.created_by` sama dengan pengguna yang sedang login (menolak **Staff TU**, **Master Admin**, maupun pengguna lain dengan HTTP `403`). Layanan **Verifikasi Dokumen** publik hanya menampilkan status keaslian, identitas penandatangan, dan hasil uji integritas SHA-256 tanpa membuka akses unduh berkas.
2. **Isolasi Kepemilikan Kredensial Penandatanganan per Peran**:
   **Kredensial Penandatanganan** hanya dimiliki oleh **Mahasiswa** (`/settings/*` dengan *guard* `role:mahasiswa`) dan **Dosen** (`/dosen/pengaturan/*` dengan *guard* `role:dosen`).
3. **Kewajiban Mutlak `{{ttd_saya}}` dan Sifat Opsional `{{qr_verifikasi}}` Tanpa Fallback Sudut**:
   Unggahan dan pengesahan **Tanda Tangan Mandiri** wajib memuat **Penanda Sistem** `{{ttd_saya}}` (serta dibatasi maksimal `10 MB` di klien dan server) tanpa mode *fallback* penempelan di sudut halaman. Penanda `{{qr_verifikasi}}` bersifat sukarela: apabila tidak disertakan, spesimen tanda tangan tetap ditempelkan pada `{{ttd_saya}}` tanpa menggambar QR visual di halaman, sementara **Kode Pengajuan** (`MND-YYYY-XXXX`) disematkan pada metadata dokumen PDF agar fitur verifikasi unggah berkas dan deteksi perubahan isi (SHA-256) di `/verification` tetap mengenali identitas dokumen.

## Considered Options

- **Alternatif yang ditolak — Menyimpan dokumen Tanda Tangan Mandiri di tabel terpisah di luar `documents`**: Ditolak karena akan memecah mekanisme **Verifikasi Dokumen** publik dan pencatatan bukti tanda tangan pada `signatures` (ADR-0005) menjadi dua jalur kueri yang duplikatif.
- **Alternatif yang ditolak — Mewajibkan `{{qr_verifikasi}}` pada semua dokumen pribadi atau menempelkan QR secara otomatis di sudut halaman**: Ditolak karena banyak dokumen pribadi **Mahasiswa** maupun **Dosen** (seperti surat pernyataan eksternal atau formulir pihak ketiga) tidak menyediakan ruang untuk gambar QR, sedangkan penempelan otomatis di sudut halaman berisiko menimpa isi teks dokumen.

## Consequences

- **Positif**:
  - Privasi dokumen pribadi **Mahasiswa** dan **Dosen** terjaga penuh dari **Staff TU**, **Master Admin**, maupun pengguna lain tanpa mengorbankan kemampuan verifikasi keaslian publik melalui kode `MND-` dan pencocokan hash SHA-256.
  - Kontrak **Penanda Sistem** pada dokumen bebas pengguna menjadi konsisten antara **Pengajuan Bebas Template** (ADR-0013) dan **Tanda Tangan Mandiri**.
- **Konsekuensi / Mitigasi**:
  - Pratinjau draf pada Tahap 2 dan unduhan pada Tahap 3 maupun tabel riwayat **Dosen** wajib melewati endpoint streaming terautentikasi, bukan tautan berkas statis.
  - Dokumen mandiri yang tidak menyertakan `{{qr_verifikasi}}` tidak memiliki kode QR tercetak untuk dipindai kamera, namun tetap dapat diverifikasi melalui input **Kode Pengajuan** `MND-YYYY-XXXX` atau unggah berkas PDF di `/verification`.
