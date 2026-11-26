# 07: Integrasi Penuh Modul Pengajuan Saya Staff TU (Paginasi Basis Data, Unduh Resmi, dan Ajukan Ulang)

**What to build:** Menuntaskan seluruh keterhubungan basis data pada modul **Pengajuan Saya** milik **Staff TU**—mengganti paginasi statis dengan paginasi server dari basis data, menghubungkan unduhan dokumen selesai ke berkas resmi terautentikasi, dan mengimplementasikan pengisian ulang formulir dari parameter `?from=` saat mengajukan ulang.

**Blocked by:** 01 (Pembersihan Kode Mati, Pintasan Pengujian UI, dan Penegakan Sesi Autentikasi), 04 (Penegakan Integritas Berkas Fisik dan Penghapusan Fallback Berkas Dummy)

**Status:** done

- [x] Seluruh daftar **Pengajuan Saya** (*Dalam Proses*, *Perlu Revisi*, *Selesai*, dan *Ditarik*) menggunakan paginasi server berbasis kueri basis data yang mempertahankan parameter filter pencarian dan **Subjek Pemohon**.
- [x] Tombol unduh pada tab *Selesai* terhubung langsung ke endpoint unduhan dokumen resmi terautentikasi (bukan tautan kosong `#`).
- [x] Mengklik *Ajukan Ulang* atau *Unggah Ulang* dengan parameter `?from=<id>` pada pengajuan berstatus perlu revisi atau ditarik otomatis mengisi ulang formulir pengajuan **Staff TU** (judul, jenis dokumen, **Subjek Pemohon**, catatan, dan rute) berdasarkan data transaksi asal milik **Staff TU** tersebut di basis data.
- [x] Pengujian unit/integrasi **Pengajuan Saya** memverifikasi paginasi, otorisasi tautan unduh, dan pengisian ulang formulir `?from=` terhadap basis data nyata.
