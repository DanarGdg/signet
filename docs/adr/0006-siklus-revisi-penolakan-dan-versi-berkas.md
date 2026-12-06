# Siklus Hidup Revisi, Penolakan Dokumen, dan Manajemen Versi Berkas

Menetapkan pembedaan ketat antara status non-terminal `revision_needed` (dokumen dikembalikan untuk perbaikan berkas lalu diperiksa ulang oleh Staff TU) dan status terminal `rejected` (pengajuan ditolak permanen tanpa opsi unggah ulang). Setiap kali pemohon atau Staff TU mengunggah draf perbaikan, sistem mencatat entri baru pada tabel `document_versions` secara *append-only* tanpa pernah menimpa berkas lama. Berkas akhir yang telah memperoleh tanda tangan digital dan nomor surat resmi pada status `signed` ditandai sebagai versi final (`is_final = 1`).

> **Catatan:** Perluasan alur revisi yang dipicu oleh pejabat dosen tahap awal menuju Staff TU ditetapkan lebih lanjut pada [ADR-0011](0011-revisi-berkas-dari-pejabat-awal-melalui-staff-tu.md).
