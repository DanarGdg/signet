# 07: Perbaikan Handoff & Panel Ringkasan Tiket pada Formulir Buat Surat Staff TU

**What to build:** Memperbaiki pengalaman **Staff TU** ketika menindaklanjuti **Tiket Permintaan Dosen** melalui tombol **Buat Surat** (`?from_request={id}`): menyajikan seluruh konteks tiket dan **Lampiran Permintaan Dosen** sebagai referensi di satu layar tanpa salah menempelkan lampiran pendukung ke slot berkas PDF surat resmi, memperbaiki prefill *Perihal* serta *Catatan untuk penandatanganan*, dan mengembalikan navigasi tombol *Batal* ke detail tiket asal.

**Blocked by:** 02: Penyaringan `Jenis Dokumen` & Penyederhanaan Formulir Buat Tiket Dosen

**Status:** done

- [x] Ketika halaman **Buat Surat** dibuka dengan `from_request={id}` yang sah (tiket aktif dalam cakupan jurusan induk dan belum memiliki dokumen resmi aktif), tampil panel/kartu **Ringkasan Tiket Permintaan Dosen** yang memuat kode tiket, nama **Dosen** pemohon, **Ditujukan Kepada** (jika diisi), **Perihal / Keperluan**, tenggat **Dibutuhkan Paling Lambat** (dalam format tanggal Bahasa Indonesia), dan catatan pemohon (jika ada).
- [x] Daftar **Lampiran Permintaan Dosen** dari tiket ditampilkan di dalam atau tepat bersama kartu ringkasan sebagai **Lampiran Referensi dari Dosen** dengan tautan unduh terautentikasi (membuka/mengunduh tanpa menghilangkan isian form), dan **tidak lagi di-auto-attach** ke slot *Berkas PDF* surat resmi (slot *Berkas PDF* selalu kosong dan sisa plumbing mati `$prefilledFile` dihapus dari controller serta view **Buat Surat**).
- [x] Kolom *Perihal* pada formulir **Buat Surat** terisi otomatis dari `purpose` (**Perihal / Keperluan**) tiket dengan fallback ke `title` bila `purpose` kosong, bukan hanya dari nama jenis surat.
- [x] Kolom *Catatan untuk penandatanganan* tidak lagi diisi otomatis dengan dump metadata mentah tiket (Tujuan / Tanggal Kegiatan berbahasa Inggris / Keperluan), sehingga bersih untuk pesan khusus **Staff TU** kepada **Verifikator** atau **Penandatangan**.
- [x] Tautan tombol *Batal* pada formulir **Buat Surat** mengarah kembali ke halaman detail **Tiket Permintaan Dosen** asal ketika `from_request` aktif (sementara pada **Buat Surat** reguler tetap mengarah ke daftar pengajuan **Staff TU** seperti sebelumnya).
- [x] Perilaku pengisian otomatis **Subjek Pemohon** (`dosen` + **Dosen** pemohon) serta penolakan prefill untuk tiket jurusan lain, tiket final, atau tiket yang sudah memiliki dokumen resmi aktif tetap terjaga.
- [x] Pengujian integrasi melalui boundary controller pengajuan **Staff TU** memverifikasi kebersihan penghapusan `$prefilledFile` via `php bin/run-single-test.php` pada test handoff **Buat Surat**.

## Comments

### Code Review Revision Required (2026-12-12)
- **[Standards — Speculative Generality / Dead Plumbing]** Di `app/Controllers/Staff/SubmissionController.php` (`create()`) dan `app/Views/staff/submissions/create.php`, variabel `$prefilledFile` masih dipertahankan dan dikirim ke view meski selalu bernilai `null` setelah penghapusan auto-attach lampiran PDF dosen. Hapus sisa plumbing mati `$prefilledFile` (dan cabang tampilan view yang tidak pernah tercapai) agar kode bersih.
- **Verifikasi terfokus:** Jalankan `php bin/run-single-test.php tests/Unit/StaffSubmissionFromRequestHandoffTest.php`.
