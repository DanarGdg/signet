# 17: Revisi Lanjutan Ticket 06 & 13 — Penyelarasan Uji Tanda Tangan Mandiri, Registrasi Suite Banner Kontekstual, dan Deduplikasi Setup View

**What to build:** Memperbarui pengujian lama `MahasiswaSelfSignTest::testSelfSignViewRenderWithEmptyAndPopulatedData` agar tidak lagi memeriksa teks tanggal `'Diperbarui ...'` yang telah dihapus sesuai spesifikasi, menambahkan metode `runAll()` pada pengujian banner kontekstual **Tanda Tangan Mandiri** dan mendaftarkannya (beserta suite integrasi **Tanda Tangan Mandiri**) ke `bin/test-workflow.php`, serta memindahkan penyiapan variabel status parsial `$isMissingPinOnly` / URL kontekstual yang terduplikasi ke dalam komponen bersama.

**Penanggung jawab asal:** Ticket 06 (`06-penyederhanaan-tanda-tangan-mandiri-dan-banner-kontekstual.md`) / Revisi Ticket 13 (`13-revisi-ticket-06-uji-tanda-tangan-mandiri-dan-partial-bersama.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] `MahasiswaSelfSignTest::testSelfSignViewRenderWithEmptyAndPopulatedData` lulus dengan memverifikasi ketiadaan `Ketentuan Pengguna` serta baris status/tanggal yang dihapus.
- [x] Suite pengujian banner kontekstual **Tanda Tangan Mandiri** memiliki metode `runAll()` dan terdaftar di `bin/test-workflow.php` dengan seluruh kasus uji lulus.
- [x] Penyiapan kondisi kekurangan PIN saja dan URL pengaturan kontekstual tidak lagi diduplikasi antara tampilan **Mahasiswa** dan **Dosen**.
