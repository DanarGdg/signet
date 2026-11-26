# 05: Penomoran Surat Resmi Berbasis Unit Akademik dan Hash SHA-256 Final pada Tanda Tangan Digital

**What to build:** Menghubungkan alokasi **Nomor Surat Resmi** ke konfigurasi pola penomoran per **Unit Akademik** yang dikelola **Master Admin** di basis data, serta memastikan pengesahan akhir **Tanda Tangan Digital** menstempel PDF secara resmi dan menyimpan hash SHA-256 berkas PDF final ke basis data.

**Blocked by:** 04 (Penegakan Integritas Berkas Fisik dan Penghapusan Fallback Berkas Dummy)

**Status:** done

- [x] Layanan alokasi **Nomor Surat Resmi** membaca pola `letter_format` milik **Unit Akademik** penerbit di basis data dan mengevaluasi token (`{urut}`, `{code}`, `{jenis}`, `{bulan}`, `{tahun}`) secara dinamis (hanya memakai pola default institusi jika kolom `letter_format` di basis data kosong).
- [x] Unit test layanan **Nomor Surat Resmi** diperbarui agar menguji pembentukan nomor surat dinamis berdasarkan `letter_format` pada **Unit Akademik** di basis data serta keunikan urutan atomik antar unit dan tahun.
- [x] Proses pengesahan akhir **Tanda Tangan Digital** menstempel tanda tangan visual, **Nomor Surat Resmi**, dan QR **Verifikasi Dokumen** (memakai base URL aplikasi dari konfigurasi, bukan localhost hardcoded) ke berkas PDF final, mencatat versi final pada **Versi Berkas**, dan menyimpan hash SHA-256 aktual dari berkas PDF final tersebut ke tabel bukti tanda tangan.
- [x] Pengujian alur **Tanda Tangan Digital** dan **Nomor Surat Resmi** lulus penuh tanpa regresi terhadap basis data aktif.
