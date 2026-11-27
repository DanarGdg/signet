# 05: Hapus Badge Baru Diperbarui pada Daftar Template Staff TU

**What to build:** Menghapus elemen badge `"Baru diperbarui"` dari halaman daftar template **Staff TU** (`/staff/templates`) agar konsisten dengan penghapusan badge serupa pada katalog template **Mahasiswa**, sambil tetap mempertahankan kolom pengelolaan versi milik **Staff TU**.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Badge/elemen HTML bertuliskan `"Baru diperbarui"` dihapus dari tampilan tabel daftar template pada `/staff/templates`.
- [ ] Kolom `VERSI`, `PENANDA`, `DIPERBARUI` (tanggal dan nama pengunggah), serta tombol aksi (`Unduh`, `Unggah Versi Baru`, dan `Riwayat Versi`) pada `/staff/templates` tetap dipertahankan dan berfungsi seperti semula.
- [ ] Pengujian tampilan terkait `/staff/templates` (seperti `StaffTemplateSuratActionModalTest`) memverifikasi bahwa `"Baru diperbarui"` tidak muncul pada HTML yang dirender sementara tabel versi dan aksi **Staff TU** tetap utuh.
