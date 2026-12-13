---
status: accepted
---

# Cakupan Unit Akademik pada Pengajuan Atas Nama dan Buku Besar Arsip Staff TU

> **Catatan Penomoran:** Nomor `0013` dipakai bersama dengan [ADR-0013: Penanda Sistem Wajib pada Pengajuan Langsung ke Dosen dan Pengajuan Bebas Template](./0013-penanda-wajib-pengajuan-langsung-dosen.md); nama kedua berkas tetap dipertahankan untuk menjaga tautan rujukan yang ada.

Menetapkan batasan cakupan **Unit Akademik** yang sengaja berbeda antar-entitas pada layar operasional **Staff TU** (antrean, pengajuan atas nama, pengajuan massal, dan **Buku Besar Arsip**), melengkapi [ADR-0002](0002-pemisahan-pembuat-dan-subjek-pemohon-dokumen.md), [ADR-0008](0008-arsip-transaksional-audit-dan-notifikasi.md), dan [ADR-0010](0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md).

## Context

[ADR-0010](0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md) telah menetapkan isolasi **Lingkup Pemeriksaan** pada antrean dokumen masuk dan formulir mahasiswa, tetapi belum membakukan aturan cakupan saat **Staff TU Program Studi** maupun **Staff TU Jurusan** menyaring **Jenis Dokumen**, memilih **Subjek Pemohon** (*Mahasiswa* atau *Dosen*), memilih pejabat pada **Tahapan Persetujuan Dokumen**, serta menelusuri **Buku Besar Arsip**.

Dalam praktik operasional akademik di lingkungan institusi, layanan surat untuk **Mahasiswa** bersifat ketat per program studi asal, sedangkan layanan surat untuk **Dosen** bersifat lintas program studi dalam satu jurusan induk yang sama (misalnya **Dosen** dengan homebase Program Studi TMD dapat meminta pembuatan surat dinas kepada **Staff TU Program Studi** TI selama masih berada dalam satu Jurusan JTIK). Tanpa dokumentasi eksplisit, perbedaan cakupan ini berisiko disalahpahami sebagai cacat isolasi oleh pengembang berikutnya dan "diperbaiki" menjadi ketat per program studi.

## Decision

1. **Cakupan Jenis Dokumen per Layar Staff TU**:
   - **Antrean Dokumen** (_diperbarui oleh [ADR-0018](0018-isolasi-ketat-antrean-staff-tu-dan-status-staff-tu-keuangan.md)_): Dropdown filter **Jenis Dokumen** diselaraskan dengan **Lingkup Pemeriksaan** aktual antrean — **Staff TU Program Studi** hanya melihat jenis berlingkup `prodi` milik prodi sendiri, jurusan induk, atau global (`NULL`); **Staff TU Jurusan** (dan **Staff TU Keuangan**) hanya melihat jenis berlingkup `jurusan` milik jurusannya atau global (`NULL`). Jalur non-TU (`langsung_dosen`, `tanda_tangan_mandiri`, dan jenis sistem `SYS-LAINNYA-DOSEN`) dikecualikan.
   - **Ajukan Dokumen, Pengajuan Massal, dan Buku Besar Arsip**: **Staff TU Program Studi** melihat dan dapat menggunakan **Jenis Dokumen** aktif berkategori `pejabat` milik prodi sendiri, jurusan induk, atau global (mengecualikan prodi saudara dan jalur non-TU); **Staff TU Jurusan** mencakup jurusan, seluruh prodi di bawahnya, dan global.
2. **Pemisahan Cakupan Subjek Pemohon Mahasiswa vs Dosen**:
   - **Mahasiswa**: Untuk **Staff TU Program Studi**, pencarian dan validasi backend ketat hanya menerima **Mahasiswa** pada **Unit Akademik** prodi miliknya sendiri. Untuk **Staff TU Jurusan**, cakupan mencakup seluruh program studi di bawah jurusannya.
   - **Dosen**: Baik **Staff TU Program Studi** maupun **Staff TU Jurusan** dapat memilih seluruh **Dosen** dalam satu **Unit Akademik** tingkat Jurusan induk (baik yang ber-homebase di jurusan, ber-homebase di prodi mana pun di bawah jurusan tersebut, maupun terafiliasi melalui `lecturer_affiliations`). Dokumen atas nama **Dosen** disimpan dengan `applicant_academic_unit_id` merujuk ke **ID Jurusan induk**. Pada antarmuka pencarian, **Staff TU Program Studi** melihat label unit seragam berupa nama **Jurusan induk**, sedangkan **Staff TU Jurusan** melihat nama **Unit Akademik** asli (prodi/jurusan) masing-masing dosen.
3. **Kesetaraan Cakupan Pilihan Pejabat pada Alur Dokumen**:
   - **Staff TU Program Studi** dan **Staff TU Jurusan** memiliki cakupan pilihan pejabat yang sama pada **Tahapan Persetujuan Dokumen** (seluruh pejabat/dosen aktif dalam satu Jurusan induk). Hak akses eksklusif **Staff TU Jurusan** tetap dibatasi pada fitur pengelolaan master **Jenis Dokumen**.
4. **Isolasi Unit Berbasis Jenis Pemohon pada Buku Besar Arsip**:
   - Pada **Buku Besar Arsip** (daftar, metrik kartu/tab, dan detail drawer), arsip berpemohon `mahasiswa` diisolasi ketat ke prodi sendiri bagi **Staff TU Program Studi** dan ke seluruh prodi di bawah jurusan bagi **Staff TU Jurusan**; sedangkan arsip berpemohon `dosen` maupun `unit_internal` dicakupkan pada **Unit Akademik** Jurusan induk yang sama bagi kedua tingkat Staff TU.

## Consequences

- **Positif**:
  - Mencegah kebocoran **Jenis Dokumen** dan data **Mahasiswa** antar program studi saudara, sekaligus tetap mengakomodasi alur nyata permintaan surat **Dosen** lintas prodi dalam satu jurusan.
  - Konsistensi data `applicant_academic_unit_id = jurusan_id` untuk dokumen **Dosen** membuat isolasi **Buku Besar Arsip** dan visibilitas riwayat surat dosen berjalan seragam untuk seluruh Staff TU dalam satu jurusan.
- **Konsekuensi / Mitigasi**:
  - Pengujian otomatis lintas peran wajib memverifikasi secara terpisah skenario **Staff TU Program Studi**, **Staff TU Jurusan**, dan **Staff TU** dari jurusan lain agar batas cakupan tidak mengalami regresi.
