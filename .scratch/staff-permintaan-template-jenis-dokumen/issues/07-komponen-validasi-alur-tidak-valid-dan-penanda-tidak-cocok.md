# 07: Komponen Validasi Alur Tidak Valid dan Penanda Tidak Cocok

**What to build:** Membangun komponen antarmuka peringatan dan penanganan error validasi visual pada konfigurasi jenis dokumen sesuai Figma Frame `#257:1637` ketika terdapat penanda template yang tidak cocok dengan alur atau terdapat jabatan penandatangan ganda dalam alur persetujuan.

**Blocked by:** 06

**Status:** closed

- [x] Mengimplementasikan komponen visual banner peringatan "Penanda tidak cocok" (Figma Frame `#257:1820`):
  - Latar belakang kuning lembut `rgba(255, 224, 139, 0.3)`, border `1px solid #F59E0B`, sudut `8px`, teks monospaced untuk tag penanda (misal `{{ttd_kajur}}`).
  - Menampilkan pesan deskriptif: "Penanda tidak cocok: `{{ttd_kajur}}` ada di template tetapi tidak ada langkah Tanda Tangan untuk Kajur."
- [x] Mengimplementasikan komponen visual kartu error "Alur tidak valid" (Figma Frame `#257:1924`):
  - Kartu langkah alur bersorot border merah `#FECACA` / `#9110D440`, latar belakang `#FEF2F2`.
  - Pesan peringatan: "Jabatan sudah ada di alur ini."
  - Banner status: "Alur tidak valid: jabatan ganda." dengan badge "Error".
- [x] Menyediakan logika validasi di sisi JavaScript dan controller untuk mencegah penyimpanan form jika terdapat konflik penanda atau duplikasi jabatan di alur persetujuan.
