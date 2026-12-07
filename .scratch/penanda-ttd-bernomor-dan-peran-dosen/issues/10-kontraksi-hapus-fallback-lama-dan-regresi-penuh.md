# 10: Kontraksi (Hapus Fallback Lama) & Verifikasi Regresi Penuh Suite Pengujian

**What to build:** Menyelesaikan fase *contract* dari *cutover* **ADR-0016** dengan menghapus seluruh *fallback* sementara dan sisa kode pemetaan penanda berbasis jabatan lama (`signatureMarkerForRole`, peta role lama, sisa referensi `{{ttd_saya}}`/`{{ttd_dosen}}`/`{{ttd_kaprodi}}`/`{{ttd_kajur}}`, serta sisa peran fungsional `Dosen Pembimbing`), menyelaraskan seluruh sisa berkas pengujian dan *fixture* uji, serta membuktikan 100% seluruh suite pengujian lulus tanpa regresi.

**Blocked by:** 09: Cutover Data Seeder & Regenerasi Seluruh Template PDF Fisik

**Status:** ready-for-agent

- [ ] Seluruh *fallback* sementara dari Ticket 01 dan utilitas pemetaan penanda berbasis nama jabatan yang sudah tidak terpakai dihapus dari kode aplikasi sehingga pratinjau, tanda tangan satuan, dan *bulk sign* bergantung penuh pada `signature_marker` eksplisit (menolak dengan error terukur bila langkah `Tanda Tangan` tidak memiliki `signature_marker`).
- [ ] Audit pencarian di seluruh kode aplikasi, skrip engine PDF, dan tampilan memastikan tidak ada lagi sisa logika aktif atau teks panduan UI yang mengacu pada `{{ttd_saya}}`, `{{ttd_dosen}}`, `{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{ttd_sekjur}}`, maupun peran sistem terpisah `Dosen Pembimbing` (selain catatan historis pada ADR lama).
- [ ] Seluruh sisa berkas pengujian unit/integrasi dan utilitas *fixture* pengujian (termasuk helper yang sebelumnya memakai `Dosen Pembimbing` atau token lama) diselaraskan ke standar `{{ttd_1}}`/`{{ttd_2}}`/`{{ttd}}`, `signature_marker`, dan peran `Dosen`.
- [ ] Seluruh suite pengujian otomatis di repositori dijalankan penuh terhadap basis data PostgreSQL nyata dan lulus 100% tanpa kegagalan maupun regresi pada modul lain (**Master Admin**, **Verifikasi Dokumen**, **Buku Besar Arsip**, **Tiket Permintaan Dosen**).
