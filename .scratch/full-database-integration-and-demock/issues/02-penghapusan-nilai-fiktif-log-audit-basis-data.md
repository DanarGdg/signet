# 02: Penghapusan Nilai Fiktif pada Log Audit Basis Data

**What to build:** Memastikan seluruh tab **Log Audit** (**Staff TU** maupun **Master Admin**) hanya menampilkan data autentik yang tercatat di basis data tanpa menyisipkan kode pengajuan palsu, nama **Dosen** statis, alur default buatan, atau alasan konfigurasi fiktif.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Model **Log Audit** tidak lagi menyuntikkan fallback kode dokumen fiktif (`PGJ-2026-0000`), nama **Dosen** hardcoded, langkah alur default buatan, maupun alasan perubahan konfigurasi generik ketika metadata perubahan belum tercatat.
- [x] Apabila kolom opsional pada entri **Log Audit** historis bernilai kosong, tampilan secara jujur menampilkan penanda kosong netral (`-`) tanpa mengarang isi.
- [x] Aksi perubahan alur dokumen, penugasan, serta konfigurasi sistem mencatat metadata perubahan terstruktur secara lengkap ke tabel **Log Audit** di basis data.
- [x] Pengujian unit **Log Audit** memverifikasi keluaran bebas nilai fiktif terhadap basis data nyata dan seluruh pengujian terkait lulus tanpa regresi.
