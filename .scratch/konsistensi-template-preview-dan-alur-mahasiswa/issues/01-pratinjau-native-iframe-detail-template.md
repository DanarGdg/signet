# 01: Pratinjau Native Iframe & Info Berkas Nyata pada Detail Template

**What to build:** Mengganti tampilan pratinjau dokumen pada halaman detail template **Mahasiswa** (`/templates/{id}`) dari kanvas *mockup* surat magang HTML/CSS menjadi pratinjau berkas fisik aktual menggunakan native `<iframe>` polos, sehingga isi pratinjau selalu identik dengan berkas yang diunduh (termasuk untuk `Surat Rekomendasi Lomba JTIK` dan `Surat Bebas Perpustakaan Mandiri`).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Endpoint unduhan atau pratinjau inline pada `TemplateController` mendukung pengiriman berkas template secara *inline* (`?inline=1` atau endpoint `/templates/{id}/preview`) menggunakan berkas fisik yang sama persis dengan berkas unduhan (bila `.pdf`, kirim `Content-Type: application/pdf` dan `Content-Disposition: inline`; bila berkas hilang, kembalikan HTTP 404).
- [ ] Seluruh kanvas *mockup* A4 HTML/CSS surat magang beserta gaya CSS khususnya dihapus dari halaman detail template `/templates/{id}`.
- [ ] Kontrol zoom in/out, tombol reset zoom, serta skrip JavaScript zoom dihapus seluruhnya dari `/templates/{id}`.
- [ ] Komponen legenda warna (`Bagian yang diisi mahasiswa (Edit di Word)` dan `Diisi Sistem (Jangan Dihapus / Diubah)`) dihapus dari `/templates/{id}`.
- [ ] Teks `"Dilengkapi penanda otomatis"` dan tautan/teks `"Unduh Berkas Mentah"` dihapus dari bilah info berkas di atas pratinjau.
- [ ] Bilah info berkas ringkas di atas pratinjau tetap dipertahankan dan menampilkan nama berkas asli, format berkas aktual (`PDF` atau `DOCX` sesuai ekstensi fisik berkas, bukan *hardcoded* `Format Microsoft Word (.docx)`), serta ukuran berkas aktual dari berkas fisik atau data versi aktif di database.
- [ ] Bila berkas aktif template berformat `.pdf`, halaman `/templates/{id}` merender elemen native `<iframe>` polos tanpa efek dekoratif tambahan yang mengarah ke URL pratinjau *inline* dari berkas tersebut.
- [ ] Bila berkas aktif template berformat `.docx` (tidak dapat dirender secara native di dalam `<iframe>` browser), halaman `/templates/{id}` tidak memasang `<iframe>` yang memicu unduhan paksa, melainkan menampilkan pesan singkat bahwa pratinjau langsung hanya tersedia untuk berkas PDF beserta tombol untuk mengunduh berkas `.docx`.
- [ ] Pengujian integrasi streaming HTTP dan render view detail template memverifikasi respons *inline* PDF identik dengan berkas unduhan, keberadaan native `<iframe>` untuk PDF (termasuk template `REC-LOMBA` dan `SBM-01`), penanganan fallback `.docx`, serta ketiadaan elemen *mockup*/zoom/legenda/teks yang dihapus.
