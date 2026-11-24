# 02: Seeder Staff TU untuk Seluruh Jurusan & Program Studi

**What to build:** Seluruh unit akademik (7 Jurusan dan 33 Program Studi) memiliki akun Staff TU definitif yang siap login. Setiap Staff TU terhubung ke unitnya masing-masing sehingga antrean verifikasi berkas awal (`checking_staff`) dan persuratan di level jurusan maupun prodi dapat dikelola secara terisolasi.

**Blocked by:** None (can start immediately)

**Status:** completed

- [x] Tabel `users` memiliki 40 akun `staff_tu` baru yang terpetakan secara deterministik ke `academic_units.id` (`1000 + unit_id`) dengan password `password123`
- [x] Tabel `staff` memetakan masing-masing akun ke unit akademik terkait, dengan `service_category = 'Admin Jurusan'` untuk unit bertipe `jurusan` dan `'Admin Prodi'` untuk unit bertipe `prodi`
- [x] Kolom `academic_units.admin_user_id` untuk seluruh 40 unit akademik terisi ID akun Staff TU penanggung jawab unit tersebut
- [x] Script bersifat idempoten dengan penanganan `ON DUPLICATE KEY UPDATE`
