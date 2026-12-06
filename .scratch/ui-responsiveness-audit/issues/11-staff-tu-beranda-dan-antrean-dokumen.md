# 11: Staff TU Operasional — Beranda dan Antrean Dokumen (Daftar, Detail, Modal, dan Sticky Bar)

**What to build:** Membuat Beranda **Staff TU** serta alur inti **Antrean Dokumen** (tab status, filter pencarian, tabel antrean, dan halaman pemeriksaan detail lengkap dengan pratinjau PDF, **Kriteria Kelayakan Berkas Awal**, **Tahapan Persetujuan Dokumen**, seluruh modal aksi `Ubah Alur`/`Teruskan`/`Tolak`/`Unggah Perbaikan`, serta bilah keputusan lengket di bawah) responsif di tablet dan ponsel tanpa menumpuk konten di belakang bilah bawah.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Pada Beranda **Staff TU**, grid kartu aksi cepat bertransisi `3 → 2 → 1` kolom, banner informasi antrean bertumpuk rapi di ponsel, dan tabel ringkasan terisolasi dalam pembungkus gulir aman.
- [ ] Pada daftar **Antrean Dokumen**, bilah filter pencarian, tab status antrean, tabel antrean (`data-table`), dan kontrol paginasi beradaptasi rapi dari `<= 992px` hingga `360px` tanpa luapan horizontal halaman.
- [ ] Pada halaman detail pemeriksaan **Antrean Dokumen**, tombol aksi header, bilah sub-aksi pratinjau + pratinjau PDF `<iframe>` bertinggi adaptif (`420px–500px` di ponsel dengan kontrol **Buka / Unduh**), kartu **Kriteria Kelayakan Berkas Awal**, informasi pengajuan, dan kartu **Tahapan Persetujuan Dokumen** bertumpuk bersih pada `<= 992px` dan `<= 576px`.
- [ ] Bilah keputusan lengket di bawah halaman menumpuk label dan tombol (`Tolak`/`Minta Revisi` dan `Teruskan`) pada `<= 768px` dengan padding bawah halaman cukup agar konten terakhir tidak tertutup, dan keempat modal aksi pemeriksaan (`Ubah Alur`, `Teruskan`, `Tolak`, `Unggah Perbaikan`) nyaman digulir pada layar kecil.
- [ ] Seluruh pengujian unit antrean **Staff TU** lulus dan tampilan desktop (`> 1200px`) tidak bergeser.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `3864b53` sudah menambahkan tombol `Buka` pada `app/Views/staff/document-queue/detail.php` serta aturan responsif pada `public/css/staff.css` dan `app/Views/staff/beranda/index.php`. Namun ditemukan 3 ketidakcocokan nama kelas CSS di `public/css/staff.css` yang membuat aturan mobile tidak bekerja pada DOM aktual:
  1. **Sticky Bottom Bar Actions Tidak Tertarget (`public/css/staff.css` baris 4027–4036):** CSS menargetkan `.decision-bar-actions` dan `.sticky-bar-actions`, padahal `app/Views/staff/document-queue/detail.php` baris 582 menggunakan **`.decision-card-actions`**. Akibatnya tombol `Tolak Dokumen` dan `Teruskan ke ...` tidak menumpuk/membungkus di `<= 768px`.
  2. **Modal Dialog Overflow Merusak Scroll Internal (`public/css/staff.css` baris 4043–4047):** Rule `@media (max-width: 768px) { .staff-modal-dialog { max-height: 90vh; overflow-y: auto; } }` bertentangan dengan arsitektur flex modal pada `staff.css` baris 915–933 (`.staff-modal-dialog form { overflow: hidden; }` yang mengharapkan body modal yang scroll sementara header/footer tetap terlihat).
  3. **Pagination Selector Mati (`public/css/staff.css` baris 4108):** CSS menargetkan `.staff-pagination-wrapper`, padahal `app/Views/components/data-table.php` baris 278 menggunakan **`.staff-table-footer`**.
- **How to Fix:**
  1. Di `public/css/staff.css` (sekitar baris 4027–4038), ganti `.decision-bar-actions` / `.sticky-bar-actions` menjadi **`.decision-card-actions`** agar di `<= 768px` tombol-tombol di `.staff-decision-bar-sticky` penuh lebar / membungkus rapi (`width: 100%; flex-wrap: wrap;`), dan pastikan `.staff-decision-bar-sticky` tetap memakai `left: 0;` di `<= 992px` (saat ini rule `left: 0` di baris 2622 ada di `@media (max-width: 1024px)`).
  2. Di `public/css/staff.css` baris 4043–4047, ganti aturan `.staff-modal-dialog` agar memakai `max-height: calc(100dvh - 24px); margin: 12px auto;` dan biarkan `.staff-modal-body` (atau elemen isi modal) yang melakukan `overflow-y: auto` tanpa memutus scroll internal form modal.
  3. Ganti `.staff-pagination-wrapper` di `public/css/staff.css` baris 4108 menjadi **`.staff-table-footer`** (`flex-direction: column; align-items: flex-start; gap: 10px;` di `<= 576px`).
  4. Verifikasi tampilan mobile Beranda **Staff TU**, Antrean Dokumen, dan Detail Antrean beserta keempat modalnya (`Ubah Alur`, `Teruskan`, `Tolak`, `Unggah Perbaikan`), lalu jalankan unit test antrean **Staff TU**.
