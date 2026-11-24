# 03: Seeder Pejabat Struktural & Dosen Lintas Jurusan

**What to build:** Setiap jurusan memiliki struktur pejabat struktural yang valid dan independen (Kajur, Sekjur, dan Kaprodi untuk setiap prodi anak) yang dipegang oleh dosen homebase jurusan tersebut, lengkap dengan kredensial tanda tangan dan PIN aktif sehingga alur pengesahan digital dan ACC di seluruh jurusan dapat diuji secara mandiri.

**Blocked by:** None (can start immediately)

**Status:** completed

- [x] Setiap jurusan memiliki akun Dosen Kajur dan Dosen Sekjur, serta setiap program studi memiliki akun Dosen Kaprodi dari unit akademiknya masing-masing
- [x] Tabel `positions` mencatat jabatan definitif untuk seluruh 7 Kajur, 7 Sekjur, dan 33 Kaprodi yang merujuk pada dosen dari unit akademik yang sesuai (tidak ada pejabat jurusan lain yang dipegang dosen TIK)
- [x] Tabel `lecturer_affiliations` mencatat afiliasi homebase primer (`is_primary = 1`) untuk seluruh dosen yang dibuat
- [x] Seluruh dosen baru memiliki entri di `user_signature_credentials` dengan spesimen tanda tangan visual default dan PIN `123456`
- [x] Tersedia 1–2 akun dosen pengajar biasa tambahan di setiap jurusan untuk pengujian verifikator/pembimbing langsung
