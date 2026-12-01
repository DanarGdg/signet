# 02: Pembatasan Hak "Minta Revisi" Khusus Pejabat Awal Sebelum Ada Persetujuan Dosen

**What to build:** Menegakkan aturan batas kewenangan antara pejabat **Dosen** pertama (sebelum ada **Tahapan Persetujuan Dokumen** **Dosen** yang disetujui/ditandatangani) dan pejabat berikutnya: opsi **Minta Revisi** hanya tersedia dan diizinkan bila belum ada langkah **Dosen** sebelumnya yang berstatus `approved`, sedangkan pejabat di langkah setelahnya hanya dapat melihat dan mengeksekusi **Tolak Permanen**.

**Blocked by:** 01 (Pemisahan Aksi "Minta Revisi" vs "Tolak Permanen" di Sisi Dosen & Notifikasi ke Staff TU)

**Status:** ready-for-agent

- [ ] Query data detail **Perlu Tindakan** **Dosen** menyertakan penanda kelayakan **Minta Revisi** yang bernilai benar hanya jika dokumen masih aktif (`in_verification` atau `waiting_signature`) dan belum terdapat satu pun baris **Tahapan Persetujuan Dokumen** non-**Staff TU** yang berstatus `approved`.
- [ ] Pada halaman detail **Dosen** di langkah pertama setelah **Staff TU** (baik bertipe **Verifikator** `ACC` maupun **Penandatangan** `Tanda Tangan`), pilihan **Minta Revisi** dan **Tolak Permanen** sama-sama ditampilkan.
- [ ] Pada halaman detail **Dosen** setelah minimal satu pejabat **Dosen** menyetujui (`ACC`) atau menandatangani dokumen, opsi **Minta Revisi** tidak ditampilkan di antarmuka sehingga hanya **Tolak Permanen** yang tersedia.
- [ ] Endpoint aksi **Dosen** dan layanan workflow permintaan revisi menolak permintaan `revision` apabila dokumen sudah memiliki langkah **Dosen** berstatus `approved` atau langkah target tidak lagi `pending` (mengembalikan error validasi yang jelas tanpa mengubah status dokumen).
- [ ] Pengujian integrasi workflow dan kontrak aksi **Dosen** memverifikasi langkah pertama (`ACC` maupun `Tanda Tangan`) diizinkan melakukan **Minta Revisi**, sedangkan langkah ke-2+ setelah langkah sebelumnya `approved` hanya diizinkan melakukan **Tolak Permanen** dan ditolak bila mencoba `revision`.
