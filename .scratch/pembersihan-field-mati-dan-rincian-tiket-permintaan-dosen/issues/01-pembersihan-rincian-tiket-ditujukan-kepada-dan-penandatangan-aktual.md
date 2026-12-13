# 01: Pembersihan Rincian Tiket, Penyelarasan Ditujukan Kepada & Info Penandatangan Aktual

**What to build:** Memutus seluruh ketergantungan kode aplikasi terhadap kolom mati `activity_date` dan `signer_role`, membersihkan tampilan detail **Tiket Permintaan Dosen** di sisi **Dosen** dan **Staff TU** (menghapus baris *Tanggal kegiatan* dan *Usulan Penandatangan*/*Penandatangan*, mengubah *Tujuan surat* menjadi **Ditujukan Kepada** yang disembunyikan bila kosong), serta menampilkan identitas **Penandatangan** aktual terakhir dari dokumen resmi tertaut pada daftar dan detail **Dosen** untuk tiket `selesai` jalur resmi.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Seluruh operasi pembacaan dan pembuatan **Tiket Permintaan Dosen** pada modul model dan controller pengajuan **Dosen** tidak lagi membaca, memilih, maupun mengirimkan `activity_date` dan `signer_role`, sementara pengajuan tiket baru tetap berjalan sukses terhadap skema basis data yang ada.
- [x] Halaman detail **Tiket Permintaan Dosen** sisi **Dosen** tidak lagi merender baris *Tanggal kegiatan* maupun baris *Usulan Penandatangan* (termasuk fallback *"Biar Staff TU yang menentukan"*), dengan penataan border baris terakhir kartu rincian tetap rapi.
- [x] Halaman detail **Tiket Permintaan Dosen** sisi **Staff TU** tidak lagi merender baris *Tanggal kegiatan* maupun baris *Penandatangan*.
- [x] Label *Tujuan surat* pada halaman detail **Tiket Permintaan Dosen** sisi **Dosen** dan sisi **Staff TU** diubah menjadi **Ditujukan Kepada**; baris tersebut tampil apabila penerima surat terisi dan disembunyikan sepenuhnya apabila kosong atau `NULL`.
- [x] Pada halaman daftar dan halaman detail **Tiket Permintaan Dosen** sisi **Dosen** untuk tiket berstatus `selesai` jalur resmi (bukan kirim langsung tanpa tanda tangan pejabat), keterangan *"Ditandatangani ..."* pada kartu *Surat terbit* dan stepper menampilkan nama atau jabatan **Penandatangan** aktual terakhir dari dokumen resmi tertaut (`related_document_id`), dan jatuh ke `'Pejabat'` apabila tidak tersedia catatan penandatangan tertaut.
- [x] Pengujian integrasi terarah memverifikasi seluruh perilaku baru di sisi **Dosen** dan **Staff TU** (detail bebas field mati, perilaku kondisional **Ditujukan Kepada**, serta tampilan **Penandatangan** aktual dan fallback `'Pejabat'`) dan lolos hijau.

## Comments

- Resolved on branch `feat/pembersihan-field-mati-dan-rincian-tiket-permintaan-dosen` via commits `2e51688` and `4c90f9c` (code review refactor). Verified with `PermintaanDosenDetailCleanupAndActualSignerTest` (4/4 PASS).
