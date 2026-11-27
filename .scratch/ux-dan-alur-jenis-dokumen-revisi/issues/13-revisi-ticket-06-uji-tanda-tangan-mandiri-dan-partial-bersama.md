# 13: Revisi Ticket 06 — Penyelarasan Uji Tanda Tangan Mandiri dan Konsolidasi Partial Kartu Kredensial

**What to build:** Memperbarui pengujian lama **Tanda Tangan Mandiri** yang masih mengharapkan elemen status/ketentuan yang sengaja dihapus, mendaftarkan pengujian banner kontekstual ke runner pengujian utama, serta mengekstrak logika banner kontekstual dan kartu `Tanda Tangan Saya` yang terduplikasi antara tampilan **Mahasiswa** dan **Dosen** ke satu partial bersama.

**Penanggung jawab asal:** Ticket 06 (`06-penyederhanaan-tanda-tangan-mandiri-dan-banner-kontekstual.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Pengujian render halaman **Tanda Tangan Mandiri** diperbarui agar selaras dengan penghapusan `Ketentuan Pengguna` serta baris status/tanggal yang disepakati di spesifikasi.
- [x] Pengujian banner kontekstual **Tanda Tangan Mandiri** terdaftar di runner pengujian utama dan lulus penuh.
- [x] Duplikasi logika status & markup kartu `Tanda Tangan Saya` serta banner kontekstual antara tampilan **Mahasiswa** dan **Dosen** disederhanakan melalui satu partial/komponen bersama yang terparameterisasi URL pengaturannya.
