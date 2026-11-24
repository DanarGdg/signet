# 01: Penyelarasan Pejabat Struktural Riil PNJ di JTIK

**What to build:** Memperbarui data profil pimpinan Jurusan Teknik Informatika dan Komputer (JTIK) pada database seeder agar mencerminkan data riil dosen dan pejabat Politeknik Negeri Jakarta (PNJ): Kajur Dr. Hata Maulana, S.Si., M.T., Kaprodi D4 TI Bambang Warsuta, S.Kom., M.T.I., Kaprodi D4 TMD Mira Rosalina, S.Pd., M.T., Kaprodi D4 TMJ Susana Dwi Yulianti, M.Kom., Kaprodi D4 RKS Iik Muhamad Malik Matin, S.Kom., M.T., dan Kaprodi D1 TKJ Eko Prasetyo, S.T., M.Kom. Saat pejabat melakukan login dan pengesahan surat dengan PIN 6 digit, identitas visual dan jejak audit yang tercatat di sistem identik dengan pejabat resmi PNJ.

**Blocked by:** None (can start immediately)

**Status:** completed

- [x] Data profil dosen di tabel `lecturers` dan akun otentikasi di tabel `users` untuk Unit ID 1 s.d. 6 diperbarui dengan nama riil, NIP resmi, dan nomor kontak dosen PNJ
- [x] Jabatan struktural di tabel `positions` dan riwayat `position_history` menghubungkan Kajur JTIK dan para Kaprodi definitif ke ID dosen PNJ yang sesuai
- [x] Seluruh pejabat PNJ memiliki data kredensial penandatanganan aktif di tabel `user_signature_credentials` dengan PIN keamanan default dan spesimen tanda tangan
- [x] Eksekusi seeder bersifat idempoten (`ON DUPLICATE KEY UPDATE`) tanpa mengubah kunci relasi pengguna lain
