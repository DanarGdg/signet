# 14: Staff TU Administrasi — Tiket Permintaan Dosen (Daftar, Detail, dan Modal) Responsif

**What to build:** Mengekstrak tata letak grid sebaris dan membuat halaman daftar serta halaman detail **Tiket Permintaan Dosen** pada portal **Staff TU** (termasuk kartu statistik 4-kolom, rincian permintaan, **Lampiran Permintaan Dosen**, kartu tindakan kanan, serta seluruh modal tindak lanjut) responsif dari ponsel hingga desktop.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Pada daftar **Tiket Permintaan Dosen** **Staff TU**, grid metrik 4-kolom (`repeat(4, 1fr)`) runtuh `4 → 2 → 1` kolom di tablet dan ponsel, bilah pencarian dan filter dropdown berbaris penuh pada `<= 576px`, dan tabel tiket terisolasi rapi di pembungkus gulir tabel.
- [ ] Pada detail **Tiket Permintaan Dosen**, grid utama 2-kolom (`1fr 340px`) menumpuk kolom tindakan di bawah rincian pada `<= 992px`, dan seluruh 8+ baris rincian (`180px 1fr`) bertumpuk vertikal yang terbaca rapi pada `<= 576px`.
- [ ] Seluruh modal tindakan pada detail **Tiket Permintaan Dosen** (seperti kirim langsung ke **Dosen**, alihkan/minta info, dan lampiran) memakai lebar dan tinggi aman `100dvh` dengan isi dapat digulir di layar `320px–576px`.
- [ ] Pengujian unit **Tiket Permintaan Dosen** tetap lulus dan tampilan desktop (`> 1200px`) terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `f6df12a` sudah mengekstrak grid 4-kolom (`.metric-grid`), grid 2-kolom (`.layout-two-col`), baris detail (`.permintaan-detail-row`), filter responsif, dan kelas `.modal-overlay`/`.modal-dialog` pada `app/Views/staff/permintaan-dosen/{index,detail}.php`. Namun ditemukan 1 masalah tata letak pada daftar tiket:
  - **Footer Paginasi Ikut Tergulir Bersama Tabel (`app/Views/staff/permintaan-dosen/index.php` baris 166–315):** Kelas `table-responsive` diletakkan pada `<div class="staff-table-card table-responsive">` yang membungkus *kedua* elemen: `<table class="staff-table" style="min-width: 960px;">` **dan** baris footer paginasi (`Menampilkan ... dari ... dokumen`) di bawahnya. Pada ponsel, footer paginasi ikut melebar `960px` dan bergeser saat tabel digulir ke kanan.
- **How to Fix:**
  1. Pada `app/Views/staff/permintaan-dosen/index.php`, keluarkan `table-responsive` dari `.staff-table-card` dan bungkus khusus elemen `<table class="staff-table" ...>` di dalam `<div class="table-responsive">...</table>`, sehingga footer paginasi tetap berada di dalam `.staff-table-card` selebar viewport.
  2. Verifikasi juga padding kontainer `.staff-queue-container` dan tombol modal kirim/tolak di `detail.php` pada layar `320px–576px`, lalu jalankan unit test **Tiket Permintaan Dosen** (`StaffPermintaanDosenViewAndDeMockTest.php`, `StaffPermintaanDosenActionFlowTest.php`).
