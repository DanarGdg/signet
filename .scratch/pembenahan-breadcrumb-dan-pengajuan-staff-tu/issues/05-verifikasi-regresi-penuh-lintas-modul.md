# 05: Verifikasi Regresi Penuh Lintas Modul

**What to build:** Menjalankan verifikasi regresi penuh di seluruh suite pengujian unit setelah seluruh tiket implementasi selesai untuk memastikan tidak ada regresi pada breadcrumb lintas portal, formulir **Ajukan Dokumen** satuan dan **Pengajuan Massal** **Staff TU**, cakupan **Unit Akademik** (**ADR-0013**, **ADR-0017**, **ADR-0018**), penanda bernomor (**ADR-0016**), maupun **Pengajuan Bebas Template** (**ADR-0021**).

**Blocked by:** 01, 02, 03, 04

**Status:** ready-for-agent

- [ ] Seluruh suite pengujian unit (`php bin/run-all-unit-tests.php`) berjalan hijau tanpa kegagalan maupun peringatan regresi.
- [ ] Tidak ada dokumen domain (`GLOSSARY.md` dan ADR terkait) yang bertentangan dengan perilaku akhir kode.
- [ ] Skenario lintas peran untuk keempat item pada spec terverifikasi konsisten tanpa efek samping pada modul terkait (**Tiket Permintaan Dosen**, **Buku Besar Arsip**, antrean **Staff TU**, dan portal **Mahasiswa** / **Dosen** / **Master Admin**).
