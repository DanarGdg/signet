# 02: Validasi Penanda PDF Ketat 1-ke-1 & Deteksi `{{nomor_surat}}`

**What to build:** Memperluas kemampuan pemindaian **Penanda Sistem** PDF agar mendukung validasi kecocokan ketat 1-ke-1 bagi slot tanda tangan (`{{ttd_1}}`, `{{ttd_2}}`, dst.): berkas ditolak apabila ada penanda wajib yang kurang **maupun** apabila ditemukan penanda tanda tangan yatim (`{{ttd}}` atau `{{ttd_*}}` di luar daftar yang diharapkan), sambil tetap membiarkan `{{qr_verifikasi}}` bersifat opsional dan melaporkan apakah penanda `{{nomor_surat}}` terdeteksi pada berkas PDF.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Pemindaian **Penanda Sistem** PDF dalam mode ketat 1-ke-1 menerima berkas PDF yang memuat tepat himpunan penanda `{{ttd_1}}..{{ttd_n}}` yang diminta, baik dengan maupun tanpa `{{qr_verifikasi}}`.
- [x] Pemindaian dalam mode ketat 1-ke-1 menolak berkas PDF bila ada penanda `{{ttd_1}}..{{ttd_n}}` yang hilang, dan melaporkan daftar penanda yang hilang secara jelas.
- [x] Pemindaian dalam mode ketat 1-ke-1 menolak berkas PDF bila ditemukan penanda tanda tangan yatim (seperti `{{ttd}}` tunggal atau `{{ttd_3}}` ketika hanya diminta `{{ttd_1}}` dan `{{ttd_2}}`), dan melaporkan daftar penanda yatim serta pesan error yang jelas.
- [x] Hasil pemindaian menyertakan indikator eksplisit apakah `{{nomor_surat}}` terdeteksi pada berkas PDF (bernilai benar bila ditemukan, salah bila tidak ditemukan) tanpa menjadikan `{{nomor_surat}}` sebagai penanda wajib.
- [x] Mode pemindaian eksisting (non-ketat untuk jenis dokumen lain) tetap kompatibel dan tidak merusak pengujian pemindaian berkas yang sudah ada.
- [x] Pengujian terhadap berkas PDF nyata memverifikasi seluruh kasus di atas (cocok tepat, kurang penanda, penanda yatim `{{ttd}}` dan `{{ttd_*}}`, dengan/tanpa `{{qr_verifikasi}}`, serta dengan/tanpa `{{nomor_surat}}`).
