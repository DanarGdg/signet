# 05: Pembenahan Template Surat, Jenis Dokumen, Riwayat & Log, & Verifikasi Dokumen

**What to build:** **Template Surat**, **Jenis Dokumen**, **Riwayat & Log**, dan **Verifikasi Dokumen** bebas dari *fallback* palsu, DOM XSS, filter/tab yang tidak sinkron, kesalahan pemetaan peran/status, *colspan*/ellipsis rusak, dan masalah responsivitas mobile.

**Blocked by:** 01: Konsistensi CSS Global, Alert Error, Skrip Layout, & Terminologi GLOSSARY

**Status:** ready-for-agent

- [ ] Pada **Template Surat**:
  - File yatim `history-modal.php` dan fallback nama dummy di `versions.php` dihapus, `versions.php` menampilkan *empty state* yang rapi saat versi kosong, placeholder pencarian dan footer paginasi disesuaikan untuk *"template"*, `DocumentTemplateVersion::formatIndonesianDate()` mengembalikan `'-'` saat timestamp kosong, `getDetailsById()` memfilter `dt.is_active = 1` bila diakses lewat controller, parameter `{id}`/`{versionId}` menjaga batas INT32 PostgreSQL, dan duplikasi rute upload versi di `config/routes.php` dirapikan (dengan kompatibilitas yang jelas).
- [ ] Pada **Jenis Dokumen**:
  - Nilai `category` pada formulir tambah/edit disimpan dan disinkronkan dengan dropdown filter halaman daftar (mencakup semua kategori yang ada di formulir).
  - DOM XSS pada pratinjau nama berkas (`create.php`) dan penyisipan label role (`_route-builder.php`) ditutup dengan `textContent` / escaping aman.
  - Jenis dokumen yang belum memiliki template tidak menampilkan versi palsu `v2.1` di halaman daftar.
  - Class CSS `.staff-card-wrapper` dan `.badge-timeline-ttd` didefinisikan secara idempoten (aturan wrapper kartu yang bersih agar mudah digabung bila Gelombang 1 Tiket 06 berjalan paralel), `fetch` di `_route-builder.php` memakai `base_url()`, dan placeholder pencarian berbunyi *"Cari nama atau kode jenis dokumen"*.
- [ ] Pada **Riwayat & Log**:
  - `getActivityLogCounts()` menerapkan filter `periode` yang sama dengan daftar tabel sehingga angka badge tab selalu sinkron.
  - Tab **Log Alur** hanya menampilkan mutasi alur dokumen dan rute default (tidak menarik log pengaturan PIN/TTD atau mutasi non-alur), subtab **Alur Default** menampilkan nama jenis dokumen dari `changes_json`, dan tautan subtab **Log Alur** mempertahankan filter `pelaku`.
  - `formatRole()` membedakan `Staff TU Jurusan` vs `Staff TU Program Studi` (dan **Master Admin**), tab **Dosen** memetakan status `rejected`, `revision_needed`, dan `withdrawn` secara akurat, dan subquery `dosen_tujuan` memiliki `ORDER BY` deterministik.
  - `colspan` *empty state* dinamis sesuai jumlah kolom tab (`8` untuk tab `dosen`, `6` untuk `pengaturan`, `7` untuk lainnya), ellipsis paginasi menampilkan titik-titik pada kedua sisi secara akurat, dan media query mobile `<= 576px` pada `activity-logs.css` menargetkan `.log-modal-box` dan `.log-detail-grid` yang sebenarnya.
- [ ] Pada **Verifikasi Dokumen**:
  - `determineStatusType()` menangani status `withdrawn` (*Ditarik*) secara eksplisit alih-alih jatuh ke `not_found`.
  - Tombol **"Coba Lagi"** berfungsi saat tab aktif adalah `upload`, tahapan berstatus `rejected` menampilkan keterangan ditolak (bukan `"Menunggu"`), dan redirect gagal validasi dari tab unggah mempertahankan `?tab=upload`.
  - Sidebar **Staff TU** menyorot **Verifikasi Dokumen** baik pada `/verification` maupun alias `/verifikasi`, dan `#pdf-filename-display` tetap terbaca rapi di layar mobile `<= 576px`.
- [ ] Pengujian otomatis memverifikasi kesesuaian hitungan log per periode, `colspan` tab log, pemetaan status `withdrawn`/`rejected`, kategori jenis dokumen, serta batas INT32 template.
