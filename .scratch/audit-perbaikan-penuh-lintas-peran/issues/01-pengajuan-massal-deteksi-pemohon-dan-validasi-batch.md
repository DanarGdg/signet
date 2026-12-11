# 01: Pengajuan Massal — Deteksi Pemohon Fleksibel, Validasi Penuh & Penanda ADR-0016

**What to build:** Memperbaiki seluruh alur **Pengajuan Massal** (`/staff/batch`) agar **Staff TU** dapat mengunggah banyak berkas PDF dengan deteksi otomatis **Subjek Pemohon** yang fleksibel (mendukung `NIM_Nama.pdf` maupun `Nama_NIM.pdf` dengan pemisah `_`, `-`, atau spasi serta panjang NIM sesuai basis data), langsung memvalidasi duplikasi lintas seluruh antrean sebelum submit akhir, menolak **Penanda Sistem** `{{ttd_*}}` yatim sesuai **ADR-0016**, serta melindungi pengiriman batch dari rute ganda maupun klik ganda. *(Batas kepemilikan paralel: khusus modul Pengajuan Massal Staff TU.)*

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Unggahan berkas bernama `NIM_Nama.pdf` maupun `Nama_NIM.pdf` (mis. `Danar Mahasiswa_4332301001.pdf`) dengan pemisah `_`, `-`, atau spasi serta panjang NIM aktif valid dalam cakupan unit otomatis memilih **Mahasiswa** yang tepat sebagai **Subjek Pemohon**.
- [ ] Ketika NIM pada nama berkas cocok dengan **Mahasiswa** aktif dalam cakupan unit tetapi segmen nama tidak identik 100% (mis. nama panggilan, akhiran duplikat OS `(1)`, atau perbedaan kecil), pemohon tetap terdeteksi otomatis disertai catatan peringatan ringan non-pemblokir.
- [ ] Tombol **"Ubah pemohon"** selalu tersedia pada setiap baris daftar pengajuan massal (baik hasil deteksi otomatis maupun pilihan manual) agar **Staff TU** dapat mengubah pemohon tanpa menghapus berkas.
- [ ] Validasi inkremental saat menambah berkas baru atau mengganti pemohon secara manual memeriksa duplikasi NIM dan duplikasi nama berkas terhadap seluruh berkas yang sedang ada di antrean batch (bukan hanya baris `pending`), sehingga konflik langsung ditandai sebelum klik submit akhir.
- [ ] Pemindaian berkas batch menolak PDF yang memiliki **Penanda Sistem** tanda tangan (`{{ttd_*}}` / `{{ttd}}`) yatim yang tidak terikat pada langkah `sign` mana pun (**ADR-0016**).
- [ ] Builder alur **Pengajuan Massal** mencegah duplikasi **Jabatan Struktural**, menyimpan langkah dosen fungsional dengan `role_label = 'Dosen'` kanonik, dan melindungi endpoint pengiriman batch dengan token idempotensi agar klik ganda atau retry jaringan tidak membuat dokumen ganda.
- [ ] **Staff TU Jurusan** dan **Staff TU Keuangan** tetap diperbolehkan memilih **Subjek Pemohon** lintas program studi dalam cakupan jurusannya.
- [ ] Seluruh pengujian unit/integrasi alur **Pengajuan Massal** lulus.
