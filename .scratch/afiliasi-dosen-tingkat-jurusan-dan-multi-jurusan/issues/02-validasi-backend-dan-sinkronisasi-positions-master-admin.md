# 02: Validasi Backend Jurusan-Only dan Sinkronisasi Tabel `positions` Master Admin

**What to build:** Memperketat validasi model backend agar homebase dan seluruh **Afiliasi Mengajar** dosen wajib bertipe `jurusan`, memindahkan pengecekan slot keterisian `Kajur`/`Sekretaris Jurusan`/`Kaprodi` ke tabel `positions`, dan menyinkronkan tabel `positions` secara otomatis saat **Master Admin** membuat atau mengubah profil **Dosen**.

**Blocked by:** 01

**Status:** done

- [x] `app/Models/LecturerAffiliation.php` (`syncAffiliations`) memvalidasi bahwa seluruh unit (primary maupun sekunder) wajib bertipe `jurusan` aktif.
- [x] `app/Models/AcademicUnit.php` (`getActiveUnitsWithLecturerRoleStatus`) membaca keterisian `Kajur`, `Sekretaris Jurusan`, dan `Kaprodi` langsung dari tabel `positions` beserta `parent_id` dan `*_lecturer_id`; `getActiveJurusanWithLecturerCount()` disederhanakan ke level jurusan.
- [x] `app/Models/User.php` (`assertActiveLecturerAffiliationUnits`) menolak `academic_unit_id` (homebase) maupun `affiliation_unit_ids` non-`jurusan`.
- [x] `app/Models/User.php` (`assertLecturerPositionAvailable` & `syncLecturerStructuralPosition`) memvalidasi `position_prodi_id` (wajib prodi aktif di bawah jurusan homebase saat jabatan `Kaprodi`), mengecek keterisian slot di `positions`, dan menyinkronkan/mengosongkan baris `positions` saat create & update dosen.
- [x] `app/Models/User.php` (`getAllUsersWithProfiles`) ikut mengembalikan `structural_position_name`, `structural_position_unit_id`, dan `structural_position_unit_name` dari `positions` untuk kebutuhan tampilan dan prefill modal Ubah Dosen.
- [x] **Revisi (Code Review):** `app/Models/User.php` (`validateProfileInput`) menegakkan allowlist jabatan terstruktur (`Ketua Jurusan`, `Sekretaris Jurusan`, `Kaprodi`, `Dosen Pengajar`) juga saat `update` dosen (`!$creating` ketika key `position` dikirim, dengan tetap kompatibel terhadap alias kanonik yang sah bila diperlukan), bukan hanya saat `$creating === true`, agar teks bebas tidak bisa masuk ke `lecturers.position` (ADR-0017 & GLOSSARY).
- [x] **Revisi (Code Review):** `app/Models/User.php` (`assertLecturerPositionAvailable`) memperluas lookup fallback `prodiId` eksisting pada tabel `positions` agar mencocokkan seluruh sinonim Kaprodi (`kaprodi`, `ketua prodi`, `ketua program studi`, `kepala prodi`, `kepala program studi`), bukan hanya `LIKE '%kaprodi%'`.
- [ ] **Revisi (Opsional / Refactor):** Sentralisasikan definisi sinonim & matcher peran struktural (`kajur`/`sekjur`/`kaprodi`) pada satu helper bersama untuk mengurangi duplikasi lintas `User`, `AcademicUnit`, `Submission`, dan `DocumentWorkflow`.

## Comments

- **Code Review (2026-12-07):** Ditemukan 2 temuan di `app/Models/User.php`: (1) validasi allowlist `position` hanya aktif saat `$creating === true` sehingga `POST /admin/pengguna/{id}/update` masih menerima jabatan teks bebas; (2) lookup fallback `positions` saat partial update Kaprodi hanya mengecek `LIKE '%kaprodi%'` dan berisiko gagal jika baris `positions.name` memakai label `Ketua Program Studi`. Status dibuka kembali ke `ready-for-agent` untuk perbaikan.
