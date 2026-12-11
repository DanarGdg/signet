# 04: Pemindahan Kriteria Kelayakan Berkas Awal ke Modal Teruskan & Pembebasan Ubah Alur

**What to build:** Menyederhanakan UX halaman detail verifikasi berkas **Staff TU** dengan memindahkan komponen **Kriteria Kelayakan Berkas Awal** (3 kotak centang + catatan pemeriksa) ke dalam popup/modal konfirmasi **Teruskan** yang muncul saat tombol **Teruskan ke {Pejabat Berikutnya}** ditekan, menegakkan validasi kelayakan beserta pencatatan **Log Audit** di sisi server, membebaskan tombol **Ubah Alur** dari syarat checklist, serta melepas dependensi checklist pada modal **Tolak/Revisi**.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Kartu inline **Kriteria Kelayakan Berkas Awal** tidak lagi dirender pada badan utama halaman detail pemeriksaan **Staff TU**.
- [x] Tombol utama **Teruskan ke {Pejabat Berikutnya}** pada bilah keputusan halaman detail berada dalam kondisi aktif sejak halaman dimuat (tidak `disabled`), dan tetap mempertahankan label target dinamis mengikuti langkah persetujuan berikutnya.
- [x] Menekan tombol utama **Teruskan ke {Pejabat Berikutnya}** membuka modal konfirmasi **Teruskan** yang memuat ringkasan alur tujuan, 3 kotak centang wajib **Kriteria Kelayakan Berkas Awal** beserta lencana progres (`0/3` hingga `3/3`), serta kolom catatan pemeriksa opsional.
- [x] Tombol kirim **Teruskan** di dalam modal tetap nonaktif hingga ketiga kotak centang **Kriteria Kelayakan Berkas Awal** dicentang, dan status centang di-reset bersih setiap kali modal dibuka untuk sesi konfirmasi baru.
- [x] Endpoint **Teruskan** di sisi server memvalidasi bahwa konfirmasi lengkap 3/3 **Kriteria Kelayakan Berkas Awal** dikirimkan (menolak permintaan tidak lengkap dengan status validasi yang sesuai), lalu mencatat konfirmasi kelayakan beserta catatan pemeriksa ke **Log Audit**.
- [x] Tombol **Ubah Alur** pada kartu *Alur dokumen* langsung membuka modal **Ubah Alur** tanpa mewajibkan **Kriteria Kelayakan Berkas Awal** dicentang terlebih dahulu; tautan pintas **Ubah alur** di dalam modal **Teruskan** tetap berfungsi.
- [x] Setelah **Staff TU** menekan **Simpan Alur** pada modal **Ubah Alur**, perubahan alur tersimpan, *timeline* dan label tombol **Teruskan** pada halaman detail diperbarui, dan modal **Ubah Alur** tertutup kembali ke halaman detail tanpa otomatis memaksa membuka modal **Teruskan**.
- [x] Membuka dan mengirim formulir pada modal **Tolak Dokumen / Minta Revisi** berjalan mulus tanpa error JavaScript maupun ketergantungan pada elemen checklist inline yang telah dihapus.
- [x] Pengujian tampilan halaman detail/modal verifikasi dan pengujian endpoint **Teruskan** (validasi server + **Log Audit**) diperbarui/ditambahkan dan lulus seluruhnya.
