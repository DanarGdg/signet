# 04: Integrasi Dinamis Panel Drawer & Rantai Pengesahan Autentik

**What to build:** Menghubungkan panel laci sisi kanan (*drawer*) ke pemanggilan asinkron (*AJAX*) untuk menyajikan metadata pemilik dokumen asli (perihal, nama, NIM/NIP, prodi, kelas/semester, nama pemeriksa Staff TU, keterangan alokasi nomor surat), merekonstruksi rantai pengesahan secara cerdas dari tahapan persetujuan nyata tanpa data dummy, serta menyesuaikan tombol aksi dan kotak alasan pembatalan secara kontekstual sesuai status dokumen.

**Blocked by:** 02: Perluasan Skema Buku Besar Arsip & Visibilitas Tab 'Menunggu TTD', 03: Eliminasi Breadcrumb & Pengunduhan Dokumen Resmi di Arsip Surat

**Status:** closed

- [x] Memperbarui pemanggilan drawer sisi kanan pada antarmuka arsip agar menarik data dinamis via `fetch('/staff/archive/' + id + '/drawer')`, menggantikan pembacaan array statis.
- [x] Mengisi bidang metadata drawer dengan data riil: perihal, nama pemohon dan identifier, nama program studi, kelas & semester mahasiswa, nama pemeriksa awal Staff TU, tanggal alokasi nomor surat, serta ukuran berkas fisik aktual.
- [x] Menyusun rantai pengesahan secara dinamis dari `document_approval_steps` (dokumen baru) atau `signatures` (dokumen riwayat lama), lengkap dengan peran penugasan, aksi (verifikasi/tanda tangan), tanggal/waktu aksi, catatan persetujuan, dan indikator status langkah (selesai, sedang aktif, atau menunggu).
- [x] Menghilangkan seluruh nama dummy hardcoded (*Intan Permata*, *Nadia Putri*, *Ir. Hendra Wijaya*, *Dr. Budi Santoso*) dari skrip drawer.
- [x] Mengadaptasi kartu alasan pembatalan sesuai Figma Frame `#286:9496` saat dokumen berstatus `dibatalkan` (*rejected* / *withdrawn*).
- [x] Mengarahkan tombol "Unduh Dokumen Sah" pada footer drawer ke `/documents/download/{id}`, menyesuaikan tombol menjadi "Pratinjau Draf" untuk dokumen menunggu tanda tangan, serta memfungsikan tombol "Salin Nomor" dengan notifikasi toast.

