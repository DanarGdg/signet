# 03: Integrasi Data Dinamis & Eliminasi Mock Riwayat dan Log Staff TU (/staff/logs)

**What to build:** Menghapus fungsi `getFigmaSeedData()` beserta ratusan baris data tiruan statis dari `App\Controllers\Staff\ActivityLogController`, menghubungkan keempat tab navigasi (*Log Aktivitas*, *Log Alur*, *Dokumen Langsung ke Dosen*, *Pengaturan*) langsung ke tabel `audit_logs` dan relasi terkait di `signet_v2`, menerapkan pagination dan filter kategori berbasis basis data, membedah `changes_json` untuk menyajikan riwayat perubahan alur dokumen secara dinamis, serta menampilkan badge unit dan peran staf yang sesuai dengan sesi pengguna aktif.

**Blocked by:** None (can start immediately)

**Status:** done

## Acceptance Criteria
- [x] Metode `getFigmaSeedData()` dan seluruh array tiruan statis (nama fiktif seperti *Nadia Putri*, *Kaylay*, *Rudi Hartono*) dihapus dari `ActivityLogController.php`.
- [x] Tab "Log Aktivitas" menyajikan data murni dari tabel `audit_logs` dengan pemetaan kategori yang tepat (`pemeriksaan`, `pengajuan`, `nomor`, `alur`).
- [x] Tab "Log Alur" memuat peristiwa penyesuaian alur dokumen dari `audit_logs` dan membedah kolom `changes_json` atau riwayat langkah untuk menampilkan komparasi alur sebelum dan sesudah.
- [x] Tab "Dokumen Langsung ke Dosen" memuat log dokumen berjenis `langsung_dosen` atau permintaan surat dinas dosen nyata dari basis data beserta nama dosen penerima.
- [x] Tab "Pengaturan" menyajikan log perubahan konfigurasi sistem (format nomor surat, perubahan jabatan, dsb.) yang tercatat pada `audit_logs`.
- [x] Angka pada badge tab utama dan sub-filter mencerminkan jumlah baris nyata yang sesuai pada basis data `signet_v2`.
- [x] Filter pencarian teks (`q`), filter pelaku, dan filter rentang waktu dieksekusi secara efisien terhadap basis data dengan klausa `LIMIT` dan `OFFSET`.
- [x] Badge identitas pada header halaman `/staff/logs` menampilkan unit kerja dan jabatan dinamis staf login (misal: "Admin Prodi Teknik Informatika" atau "Admin Jurusan JTIK"), bukan teks statis.
- [x] Menjalankan `php -l` pada `ActivityLogController.php` dan `app/Views/staff/activity-logs/index.php` bebas dari kesalahan sintaks.

