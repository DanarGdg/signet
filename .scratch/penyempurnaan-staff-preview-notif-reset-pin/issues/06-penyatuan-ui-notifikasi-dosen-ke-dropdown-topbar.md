# 06: Penyatuan Antarmuka Notifikasi Dosen ke Dropdown Lonceng Topbar

**What to build:** Menghapus laci samping (*slide-over drawer*) notifikasi khusus **Dosen** sepenuhnya dan menyatukan peran **Dosen** ke komponen dropdown lonceng **Notifikasi** topbar standar yang sama persis dengan **Mahasiswa**, **Staff TU**, dan **Master Admin**, lengkap dengan tombol tandai dibaca per item, tandai semua dibaca, serta navigasi otomatis berbasis `target_url` dari API **Notifikasi**.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Layout portal **Dosen** tidak lagi mengaktifkan flag laci notifikasi khusus maupun memuat markup, stylesheet, atau script laci notifikasi khusus **Dosen**; seluruh aset dan percabangan kondisional khusus laci **Dosen** pada topbar dihapus bersih.
- [x] Menekan ikon lonceng **Notifikasi** pada portal **Dosen** membuka dropdown popover standar yang identik tampilan dan perilakunya dengan peran **Mahasiswa**, **Staff TU**, dan **Master Admin**.
- [x] Setiap item notifikasi belum dibaca di dropdown peran **Dosen** menyediakan tombol **"Tandai dibaca"** per item di samping tombol **"Tandai semua dibaca"**, dan keduanya memperbarui status baca serta angka lencana lonceng melalui API **Notifikasi** bersama.
- [x] Menekan item notifikasi belum dibaca atau tautan **"Lihat Detail"** pada peran **Dosen** otomatis menandai item tersebut sebagai dibaca lalu mengarahkan pengguna ke `target_url` yang dikembalikan API **Notifikasi** (termasuk tautan detail dokumen maupun halaman pengaturan PIN untuk notifikasi non-dokumen).
- [x] Pengujian rendering layout/topbar **Dosen** serta pengujian resolusi `target_url` API **Notifikasi** untuk **Dosen** berjalan dan lulus seluruhnya tanpa sisa referensi aset drawer yang dihapus.
