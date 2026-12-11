# 02: Pengajuan Tunggal, Teruskan, FlowBuilder, Beranda & Antrean Staff TU

**What to build:** Memperbaiki keamanan, validasi penanda, dan keandalan alur **Pengajuan Tunggal Staff TU**, aksi **Teruskan**, modal **Ubah Alur** (`FlowBuilder`), kartu statistik **Beranda Staff TU**, sinkronisasi filter AJAX **Antrean Dokumen**, serta tampilan detail **Pengajuan Saya**. *(Batas kepemilikan paralel: khusus modul Pengajuan Tunggal, Aksi Antrean, FlowBuilder, Beranda, dan Pengajuan Saya Staff TU — tidak menyentuh penjaga akses pratinjau/unduh bersama milik tiket 05.)*

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Endpoint `Teruskan` menolak atau mengabaikan payload `steps` yang disuntikkan klien tanpa melalui validasi penuh (unit cakupan, dosen aktif, struktur langkah, anti-duplikasi jabatan struktural), sehingga tidak ada approver tidak sah yang dapat disisipkan.
- [ ] Penyimpanan **Pengajuan Tunggal Staff TU** dan **Ubah Alur** pada dokumen yang sudah berjalan (`in_verification`, `waiting_signature`) menolak berkas dengan **Penanda Sistem** `{{ttd_*}}` / `{{ttd}}` yatim (**ADR-0016**).
- [ ] **Staff TU** tetap diizinkan menggunakan **Ubah Alur** pada dokumen *Pengajuan Saya* miliknya sendiri, teks modal konfirmasi pengajuan tunggal diselaraskan agar tidak menyatakan alur tidak dapat diubah, dan akses antrean atas dokumen milik **Pembuat Dokumen** lain tetap mematuhi isolasi ketat **ADR-0018**.
- [ ] Pada `FlowBuilder` (`Ubah Alur`): aksi reset ke rute default tidak menduplikasi langkah yang sudah disetujui dan selalu memprioritaskan unit dokumen saat mencocokkan Kaprodi; dokumen hasil **Pengalihan ke Staff TU** (termasuk langkah dosen fungsional dan **Pengajuan Bebas Template** berpenanda `{{ttd}}` tunggal) dimuat dan disimpan tanpa gagal; validasi klien ikut mencegah jabatan struktural ganda; dan dokumen berstatus `withdrawn` tampil dengan label `"Ditarik"` tanpa tombol **Ubah Alur**.
- [ ] Pada **Pengajuan Tunggal Staff TU**: duplikasi idempotensi menghapus berkas unggahan yatim; kegagalan simpan DB tetap menjaga `old_input`; referensi berkas prefill usang dibersihkan setelah galat validasi berkas; validasi klien memblokir submit saat pemindaian penanda belum lolos atau masih berjalan; pengajuan ulang (`?from=`) mempertahankan `role_label`, `signature_marker`, serta memverifikasi jenis dokumen masih aktif dalam cakupan; dan label unit serta peran di linimasa pratinjau akurat.
- [ ] Pada **Beranda Staff TU**: kartu *"Pengajuan dalam Proses"* menghitung *Pengajuan Saya* aktif milik Staff TU terkait dan mengarah ke `/staff/pengajuan-saya/dalam-proses`; badge mati `langsung_dosen` pada daftar pemeriksaan dihapus.
- [ ] Pada **Antrean & Pengajuan Saya**: filter/pencarian/pagination AJAX antrean menyinkronkan URL browser dan tautan tab status; join unit antrean konsisten memakai `COALESCE`; kolom *Semester & Kelas* menampilkan semester dan kelas; serta detail *Pengajuan Saya* menampilkan nama pejabat approver/prodi dan penghitung halaman dinamis.
- [ ] Seluruh pengujian unit/integrasi pengajuan tunggal, `Teruskan`, `Ubah Alur`, Beranda, Antrean, dan *Pengajuan Saya* lulus.
