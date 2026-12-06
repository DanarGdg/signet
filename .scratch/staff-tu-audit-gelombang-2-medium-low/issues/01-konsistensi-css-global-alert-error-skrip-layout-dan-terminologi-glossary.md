# 01: Konsistensi CSS Global, Alert Error, Skrip Layout, & Terminologi GLOSSARY

**What to build:** Seluruh pesan flash error tampil dengan gaya peringatan yang benar, layout **Staff TU** mendukung daftar `$scripts` dan mengisolasi CSS log agar tidak merusak tabel halaman lain, helper JS global bebas duplikasi/XSS, serta label unit, jabatan, dan terminologi **GLOSSARY** di seluruh layar **Staff TU** bebas prefiks ganda dan salah eja.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Gaya `.alert-error` didefinisikan di stylesheet komponen (atau seluruh pemanggilan `Flash::set('error', ...)` diselaraskan ke `'danger'`) sehingga pesan error di **Ajukan Dokumen** dan **Pengajuan Massal** tampil sebagai banner error merah.
- [ ] Layout `layouts/staff.php` merender daftar `$scripts` opsional secara konsisten dengan layout peran lainnya, dan `activity-logs.css` di-scope khusus halaman **Riwayat & Log** sehingga tidak menimpa `.staff-doc-title`, `.staff-table`, maupun `.staff-user-name` di halaman **Antrean Dokumen**, **Pengajuan Saya**, dan **Buku Besar Arsip**.
- [ ] Duplikasi fungsi `toggleMobileSidebar` dan `closeMobileSidebar` di `app.js` dibersihkan menjadi satu definisi tunggal (mempertahankan scroll lock dan `aria-expanded`), dan `window.showLoading(message)` meng-escape pesan sebelum menyisipkannya ke DOM.
- [ ] Prefiks ganda `"Jurusan Jurusan ..."` dan `"Prodi Jurusan ..."` serta duplikasi nama unit pada label jabatan (`"Kepala Program Studi Teknik Informatika Teknik Informatika"`) di **Beranda**, **Antrean Dokumen**, **Ajukan Dokumen**, dan **Pengajuan Saya** dibersihkan.
- [ ] Istilah di seluruh antarmuka **Staff TU** diselaraskan dengan **GLOSSARY**: `"Pengajuan Masal"` diperbaiki menjadi `"Pengajuan Massal"` di sidebar dan badge **Pengajuan Saya**, `"No. Pengajuan"` diselaraskan ke `"Kode Pengajuan"`, `"Checklist verifikasi"` diselaraskan ke `"Kriteria Kelayakan Berkas Awal"`, dan label pengenal **Dosen** menampilkan `NIP` (bukan `NIM`).
- [ ] Pengujian otomatis memverifikasi isolasi CSS, rendering layout/sidebar/alert, dan tidak adanya pelanggaran terminologi pada view terkait.
