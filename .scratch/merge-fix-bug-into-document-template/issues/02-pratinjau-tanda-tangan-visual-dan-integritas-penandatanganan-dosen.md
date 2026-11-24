# 02: Pratinjau Tanda Tangan Visual & Integritas Kriptografis Penandatanganan Dosen

**What to build:** Dosen dapat meninjau letak penempatan tanda tangan visual dan kode QR sebelum membubuhkan PIN melalui modal pratinjau tanda tangan (`signature-preview`) pada halaman detail dan kartu mahasiswa, dengan tetap menggunakan resolusi PIN terpusat serta merekam hash kriptografis SHA-256 yang valid pada bukti tanda tangan elektronik.

**Blocked by:** 01: Preservasi Master Seeder PNJ, Runner Pengujian, dan Sinkronisasi Dokumentasi

**Status:** done

- [x] Controller tindakan dosen menyediakan endpoint `signature_preview=1` yang mengembalikan pratinjau PDF visual penempatan tanda tangan.
- [x] Halaman detail tindakan dosen menampilkan modal pratinjau visual tanda tangan sebelum beralih ke modal input PIN.
- [x] Tombol aksi tanda tangani pada daftar tindakan dan kartu mahasiswa mengarahkan ke modal pratinjau tanda tangan.
- [x] Aksi penandatanganan dosen tetap memvalidasi kredensial via `UserSignatureCredential::resolvePinForWorkflow()` terpusat.
- [x] Aksi penandatanganan dosen menghasilkan hash kriptografis SHA-256 yang valid (bukan string kosong) dan menyimpannya pada tabel tanda tangan elektronik.
