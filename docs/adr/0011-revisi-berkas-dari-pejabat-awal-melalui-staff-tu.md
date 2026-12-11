---
status: superseded by ADR-0020
---

> **Superseded:** Keputusan pada ADR ini telah digantikan sepenuhnya oleh [ADR-0020](0020-penolakan-dokumen-permanen-tanpa-siklus-revisi.md). Siklus `Minta Revisi` (`revision_needed`) telah dihapus sehingga setiap penolakan pada seluruh tahapan bersifat permanen (`rejected`).

# Revisi Berkas dari Pejabat Awal Melalui Staff TU

Memperluas [ADR-0006](0006-siklus-revisi-penolakan-dan-versi-berkas.md) dengan memisahkan kewenangan **Minta Revisi** (`revision_needed`) dan **Tolak Permanen** (`rejected`) pada sisi pejabat dosen, serta menjadikan Staff TU sebagai loket penanganan pertama ketika pejabat awal mengembalikan dokumen untuk revisi.

## Context

Sebelumnya, UI Dosen hanya menyediakan satu tombol **Tolak** yang langsung menutup dokumen secara permanen (`rejected`), sementara jalur `revision_needed` hanya dapat dipicu oleh Staff TU dan hanya mengizinkan Pembuat Dokumen (Mahasiswa) yang mengunggah ulang berkas. Ketika dokumen sudah telanjur diteruskan oleh Staff TU dengan kekeliruan berkas atau alur persetujuan, pejabat awal tidak memiliki cara untuk mengembalikan dokumen agar diperbaiki oleh Staff TU.

## Decision

1. **Pemisahan Minta Revisi dan Tolak Permanen di Sisi Dosen**:
   Pejabat dosen memiliki dua keputusan berbeda: **Minta Revisi** (status non-terminal `revision_needed`) dan **Tolak Permanen** (status terminal `rejected`, tidak dapat dibuka kembali lewat UI).
2. **Batas Kewenangan Minta Revisi (Hanya Sebelum Ada Persetujuan Dosen)**:
   Opsi **Minta Revisi** hanya tersedia bagi pejabat dosen pertama setelah Staff TU (selama belum ada tahapan dosen sebelumnya yang berstatus `approved`), baik perannya Verifikator (`ACC`) maupun Penandatangan (`Tanda Tangan`). Begitu minimal satu pejabat dosen sudah menyetujui atau menandatangani, pejabat berikutnya hanya memiliki opsi **Tolak Permanen** sehingga tahapan yang sudah disahkan tidak pernah perlu di-reset akibat perubahan berkas.
3. **Staff TU Sebagai Penindak Pertama Revisi dari Dosen**:
   Ketika pejabat awal memilih **Minta Revisi**, dokumen berstatus `revision_needed` dan masuk ke tab **Ditolak** pada antrean Staff TU. Dari halaman detailnya, Staff TU dapat langsung melakukan **Unggah Perbaikan**, **Ubah Alur**, mengisi **Checklist Verifikasi**, lalu **Teruskan** kembali ke pejabat (yang me-reset status langkah ditolak ke `pending` dan membersihkan alasan penolakan), atau memilih **Kembalikan ke Mahasiswa** jika perbaikan harus dilakukan oleh pemohon.
4. **Penguncian Unggah Ulang Mahasiswa Selama Ditangani Staff TU**:
   Selama status `revision_needed` berasal dari permintaan revisi pejabat dosen (masih berada di tanggung jawab Staff TU), tombol **Unggah Ulang** di sisi Mahasiswa ditahan dengan keterangan bahwa revisi sedang ditangani Staff TU untuk mencegah konflik pembaruan versi berkas secara bersamaan. Akses unggah ulang Mahasiswa hanya dibuka apabila `revision_needed` diteruskan/dikembalikan oleh Staff TU.

## Consequences

- **Positif**:
  - Kesalahan berkas atau alur yang lolos ke pejabat pertama tidak lagi memaksa pengajuan hangus permanen (`rejected`) atau memaksa mahasiswa mengulang pengajuan dari nol.
  - Tidak terjadi dilema pembatalan tanda tangan/persetujuan tahap sebelumnya karena pejabat tahap ke-2 dst tidak dapat memicu perubahan berkas.
  - Mahasiswa dan Staff TU tidak saling menimpa versi berkas saat status `revision_needed` aktif.
- **Konsekuensi / Mitigasi**:
  - Sistem membedakan asal status `revision_needed` (dari Staff TU ke Mahasiswa vs dari Pejabat Awal ke Staff TU) melalui penanda tahapan yang berstatus `rejected` pada `document_approval_steps`.
  - Tampilan detail antrean Staff TU dan daftar revisi Mahasiswa harus menyesuaikan visibilitas aksi berdasarkan asal `revision_needed` tersebut.
