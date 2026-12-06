# 02: Pembenahan Beranda & Antrean Dokumen (Paginasi, Versi, Modal, & UI)

**What to build:** Tautan dan tampilan **Beranda** akurat tanpa data hardcoded, **Antrean Dokumen** memiliki paginasi basis data nyata, pemilih versi berkas sinkron dengan Buka/Unduh, validasi unggah/tab ketat, CSS status dan modal tolak/revisi lengkap, serta skrip detail bebas bug encoding dan ID hardcoded.

**Blocked by:** 01: Konsistensi CSS Global, Alert Error, Skrip Layout, & Terminologi GLOSSARY

**Status:** ready-for-agent

- [ ] Pada **Beranda** (`beranda/index.php` dan `Document::getStaffQueue()`): tautan `"atau ajukan banyak sekaligus >"` mengarah ke `/staff/batch`, banner `"Lihat dokumen terlama"` mendukung pengurutan dari yang paling lama (`?sort=oldest`), fallback sapaan `'Aulia'` dihapus, dan sel kolom Alur yang kosong menampilkan `-`.
- [ ] Pada **Antrean Dokumen**:
  - `Document::getStaffQueue()` menerapkan paginasi nyata (`LIMIT`/`OFFSET`) dengan tombol Sebelumnya/Berikutnya yang berfungsi dan mempertahankan filter/tab aktif, sementara tombol/state mati `batchAction` yang tidak punya UI maupun respons sukses palsu dibersihkan (dan `cursor: grab` palsu pada kartu langkah dihapus jika tidak ada drag-and-drop).
  - Pemilih versi `#docVersionSelect` pada detail memperbarui `href` tombol **Buka** dan **Unduh Dokumen** (`?v=`), endpoint `/documents/download/{id}` mendukung parameter `?v=` yang tervalidasi milik dokumen tersebut, dan toolbar pratinjau/unduh tetap tersedia untuk status non-handle (`in_verification`, `waiting_signature`, `signed`, `rejected`).
  - `DocumentActionController::uploadRevision()` memvalidasi MIME type nyata, magic bytes `%PDF-`, dan `size > 0`; `apiQueue()` menormalisasi parameter `tab` ke whitelist yang sah sehingga nilai tidak valid tidak membocorkan dokumen `draft`/`withdrawn`.
  - CSS `.signed`, `.in-verification`, `.waiting-signature` ditambahkan di `staff.css`, langkah `staff_tu` aktif disorot saat status `checking_staff`, node statis TU menampilkan nama unit dinamis (bukan hardcoded prodi), atribut `style` ganda pada tombol Move Up/Down digabung, dan fallback alasan penolakan fiktif dihapus.
  - Modal Tolak/Kembalikan tidak menimpa isi textarea saat menindaklanjuti revisi dari pejabat awal (`$isRevisionFromApprover`), menyediakan opsi **Tolak Permanen** (`rejected`) yang jelas terpisah dari **Minta Revisi** (`revision_needed`), dan pesan sukses menyesuaikan jenis pemohon (tidak hardcoded `"mahasiswa"`).
  - `escapeHtml()` tidak dideklarasikan ganda, `e(addslashes(...))` di `detail.php` dan double-encoding `docCode` di `staff-queue.js` diperbaiki, judul halaman detail menampilkan `"Periksa Dokumen"` untuk revisi dari pejabat, dan teks pratinjau default `forward-modal.php` mengikuti langkah aktual.
- [ ] Pengujian otomatis memverifikasi paginasi, pengunduhan versi `?v=`, validasi PDF/whitelist tab, opsi tolak permanen vs revisi, dan keutuhan DOM detail antrean.
