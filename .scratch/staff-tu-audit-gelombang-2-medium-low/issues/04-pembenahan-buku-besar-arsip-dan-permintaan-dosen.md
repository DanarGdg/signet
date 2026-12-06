# 04: Pembenahan Buku Besar Arsip dan Permintaan Dosen

**What to build:** **Buku Besar Arsip** menyajikan data pemeriksa/penandatangan autentik tanpa tahun hardcoded, drawer bebas race condition dan aman untuk keyboard/XSS, serta **Permintaan Dosen** memiliki filter konsisten, paginasi nyata, tanggal dan alasan akurat, dan aman dari integer overflow PostgreSQL.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Pada **Buku Besar Arsip**:
  - View/kueri arsip mengecualikan jalur non-TU (`tanda_tangan_mandiri`, `langsung_dosen`) atau menampilkannya secara akurat tanpa fallback palsu (`'Admin Prodi Teknik Informatika'`, `'Staff TU'`, maupun staf acak pertama di tabel `staff`).
  - Dropdown filter **Tahun** dan nilai bawaannya dimuat dinamis sesuai tahun kalender/data arsip (tidak hardcoded `2026`), serta input `?year=` non-numerik divalidasi dengan aman.
  - Metrik kartu `BULAN INI` diselaraskan definisi tanggal efektif dan zona waktunya (`Asia/Jakarta`) agar cocok dengan filter tanggal preset `Bulan ini`.
  - Kolom `Kelas & SMT` pada drawer menampilkan informasi kelas dan semester mahasiswa (`stu.semester`).
  - Tombol salin nomor surat tidak memakai interpolasi string mentah dalam `onclick` (gunakan `data-*` + event listener agar bebas JS string injection), `openArchiveDrawer()` mereset tautan/status sebelumnya dan menggunakan guard urutan request agar bebas *race condition*, tombol `Escape` menutup `#archiveDrawer`, dan `showToast()` memanggil `clearTimeout()`.
  - Seluruh tanggal menggunakan format bahasa Indonesia yang konsisten (tanpa `"WIB"` bila jam tidak ditampilkan), status `withdrawn` menampilkan label `Ditarik`, *empty state* membedakan tidak ada data vs hasil filter/pencarian nihil, parameter `tab` dinormalisasi ke whitelist, pencarian `ILIKE` meng-escape `%`/`_`/`\`, alias `/staff/arsip-surat` tetap terjaga di form/tab/paginasi, file/cabang mati (`detail-drawer.php`, `has_action_btn`) dan dead dependencies dibersihkan, serta peringatan informatif tampil bila akun staf belum terhubung ke unit.
- [ ] Pada **Permintaan Dosen**:
  - Link tab mempertahankan filter `doc_type`, dropdown `doc_type` dimuat dinamis dari jenis dokumen relevan (tidak terbatas 3 opsi hardcoded), label `"Ditujukan ke"` menampilkan unit aktual (tidak hardcoded `"Admin Prodi"`), dan daftar memakai paginasi basis data nyata (tetap kompatibel baik sebelum maupun sesudah tab/kartu `menunggu_info` disembunyikan oleh Gelombang 1).
  - Layar detail menghitung sisa hari `needed_by` dan menampilkan timestamp langkah secara dinamis dari basis data (menghapus hardcoded `7 hari lagi`, `5 Nov 2026`, `8 Nov 2026`), membedakan tajuk **Ditolak oleh Staff TU** vs **Dibatalkan oleh Dosen Pemohon**, menampilkan badge ekstensi lampiran yang sebenarnya (bukan selalu `XLSX`), menghapus breadcrumb manual duplikat (dan memastikan tautan Home mengarah ke `/staff/dashboard`), serta meng-escape `$badge['label']` / `$stBadge['label']`.
  - Parameter `{id}` pada rute `/staff/permintaan-dosen/{id}` memvalidasi batas integer 32-bit PostgreSQL (`<= 2147483647`) agar tidak memicu `SQLSTATE[22003]` HTTP 500, perilaku `detail()` diselaraskan dengan `send()`/`reject()`, dan dead code dibersihkan.
- [ ] Pengujian otomatis memverifikasi metadata autentik arsip, validasi `?year=` & `tab`, filter/paginasi **Permintaan Dosen**, serta ketahanan terhadap `{id}` melebihi batas INT32.
