---
status: accepted
---

# Penanda Sistem Wajib pada Pengajuan Langsung ke Dosen dan Pengajuan Bebas Template

> **Catatan Penomoran:** Nomor `0013` dipakai bersama dengan [ADR-0013: Cakupan Unit Akademik pada Pengajuan Atas Nama dan Buku Besar Arsip Staff TU](./0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md); nama kedua berkas tetap dipertahankan untuk menjaga tautan rujukan yang ada.
>
> **Pembaruan (ADR-0016):** Token penanda tanda tangan `{{ttd_dosen}}` pada keputusan ini dibakukan menjadi `{{ttd}}` melalui [ADR-0016](./0016-penanda-tanda-tangan-bernomor-dan-peran-dosen-generik.md). Kewajiban keberadaan penanda tanda tangan, sifat opsional `{{qr_verifikasi}}`, dan penolakan *fallback* sudut tetap berlaku.
>
> **Pembaruan (ADR-0021):** Khusus **Pengajuan Bebas Template** (`Lainnya`), jalur dialihkan dari `SYS-LAINNYA-DOSEN` (**Pengajuan Langsung ke Dosen**) ke `SYS-LAINNYA` melalui pemeriksaan awal **Staff TU** dengan penanda bernomor `{{ttd_1}}`, `{{ttd_2}}`, dst. sesuai [ADR-0021](./0021-pengajuan-bebas-template-berbasis-usulan-alur-dan-pemeriksaan-staff-tu.md). Ketentuan jalur tunggal `{{ttd}}` tetap berlaku untuk **Jenis Dokumen** bertemplate berlingkup `dosen` (seperti `ACC-TA`).

Menetapkan bahwa **Pengajuan Bebas Template** (`Lainnya` / `SYS-LAINNYA-DOSEN`) tetap mewajibkan **Penanda Sistem** `{{ttd_dosen}}` pada berkas PDF unggahan, membakukan pemetaan peran dosen tujuan ke `{{ttd_dosen}}`, serta menjadikan `{{qr_verifikasi}}` opsional pada jalur bebas template.

## Context

Sebelumnya, **Pengajuan Bebas Template** pada jalur **Pengajuan Langsung ke Dosen** mengizinkan Mahasiswa mengunggah berkas PDF bebas tanpa memeriksa keberadaan **Penanda Sistem** saat pengajuan. Di sisi lain, modal pratinjau hasil tanda tangan Dosen mewajibkan keberadaan penanda tanda tangan pada PDF agar posisi spesimen dapat dirender sebelum konfirmasi PIN.

Selain itu, sistem memetakan label tahapan `Dosen Tujuan` secara literal menjadi `{{ttd_dosen_tujuan}}`, padahal template resmi pada jalur yang sama (`ACC-TA`) menggunakan penanda `{{ttd_dosen}}`. Akibatnya, pengajuan bebas template selalu gagal dengan status `422` ketika Dosen membuka pratinjau tanda tangan.

## Decision

1. **Kewajiban `{{ttd_dosen}}` pada Pengajuan Bebas Template**:
   Formulir pengajuan Mahasiswa menampilkan peringatan eksplisit sebelum unggah berkas bahwa **Pengajuan Bebas Template** (`Lainnya`) wajib menyematkan penanda `{{ttd_dosen}}`. Validasi unggah dan proses simpan pengajuan memindai berkas PDF dan menolak pengajuan apabila `{{ttd_dosen}}` tidak ditemukan.
2. **Pemetaan Konsisten Label Peran Dosen ke `{{ttd_dosen}}`**:
   Label tampilan tahapan di antarmuka dan basis data tetap dipertahankan sebagai `Dosen Tujuan` (dan `Dosen Pembimbing` pada rute `ACC-TA`), sedangkan resolusi **Penanda Sistem** untuk peran dosen pada jalur **Pengajuan Langsung ke Dosen** dibakukan ke `{{ttd_dosen}}`.
3. **Sifat Opsional `{{qr_verifikasi}}` pada Pengajuan Bebas Template**:
   Penanda `{{qr_verifikasi}}` tidak diwajibkan pada **Pengajuan Bebas Template**; QR verifikasi ditempel hanya apabila Mahasiswa menyematkannya secara sukarela. Keabsahan berkas tetap dapat diuji pada layanan **Verifikasi Dokumen** melalui **Kode Pengajuan** atau unggah berkas PDF (pencocokan hash SHA-256).

## Considered Options

- **Alternatif yang ditolak — Penempelan tanda tangan *fallback* di sudut halaman tanpa penanda**: Mengizinkan PDF bebas tanpa `{{ttd_dosen}}` dengan menempelkan spesimen pada koordinat sudut bawaan saat pratinjau dan finalisasi. Ditolak karena tata letak dokumen bebas Mahasiswa beragam sehingga penempelan di sudut bawaan berisiko menimpa isi surat atau berada di posisi yang tidak sesuai ekspektasi.

## Consequences

- **Positif**:
  - Posisi tanda tangan pada pratinjau Dosen dan hasil akhir selalu presisi di titik yang ditentukan Mahasiswa melalui `{{ttd_dosen}}`.
  - Menghilangkan kegagalan `422` pada modal pratinjau Dosen untuk dokumen `Lainnya` dan menyatukan standar penanda jalur `langsung_dosen` ke `{{ttd_dosen}}`.
- **Konsekuensi / Mitigasi**:
  - Mahasiswa yang mengajukan berkas `Lainnya` harus menyisipkan teks `{{ttd_dosen}}` di PDF sebelum mengunggah; antarmuka pengajuan harus memberi panduan sejak awal sebelum file dipilih.
  - Dokumen `Lainnya` tanpa `{{qr_verifikasi}}` tidak menampilkan gambar QR di PDF hasil akhir, sehingga verifikasi publik mengandalkan **Kode Pengajuan** atau pencocokan hash berkas PDF.
  - Skenario uji E2E pada `modul-3-langsung-dosen-runbook.md` (Case 2) perlu diperbarui agar mencerminkan penolakan PDF tanpa `{{ttd_dosen}}` dan penggunaan PDF yang memuat `{{ttd_dosen}}`.
