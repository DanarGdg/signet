# 05: Dukungan Multi-Jurusan pada Pengajuan Langsung Mahasiswa, Staff Submission, dan Resolusi Pejabat Berbasis `positions`

**What to build:** Melengkapi celah multi-jurusan pada sisi **Mahasiswa** (**Pengajuan Langsung ke Dosen**) dan **Staff TU** (**Ajukan Dokumen** / **Pengajuan Massal**), serta memastikan seluruh resolusi pejabat struktural (`Kaprodi`, `Kajur`, `Sekretaris Jurusan`) memprioritaskan tabel `positions` setelah homebase seluruh Kaprodi berpindah ke Jurusan.

**Blocked by:** 01, 02

**Status:** done

- [x] `app/Models/DocumentType.php` (`getSignersByUnit`) menyertakan `lecturer_affiliations` agar dosen yang memiliki afiliasi mengajar di jurusan induk mahasiswa muncul dalam pilihan **Pengajuan Langsung ke Dosen**.
- [x] `app/Models/StaffSubmission.php` (`positionsFor` & `resolveFallbackStepLecturer`) membaca pejabat struktural (`Kaprodi`, `Kajur`, `Sekretaris Jurusan`) dari tabel `positions` untuk seluruh unit dalam cakupan jurusan dan menyertakan dosen lintas jurusan melalui `lecturer_affiliations`.
- [x] `app/Services/DocumentWorkflow.php` (`resolveApprovalStepUserId`) dan `app/Models/Submission.php` (`resolveOfficialForDisplay`) memprioritaskan lookup tabel `positions` berdasarkan `academic_unit_id` target (prodi untuk Kaprodi, jurusan untuk Kajur/Sekjur) sebelum fallback ke `lecturers.position`.
- [x] `app/Models/DosenDashboard.php` memperbaiki lookup jabatan struktural pada `positions` agar mencari berdasarkan `p.lecturer_id = l.id` (tidak mengasumsikan `p.academic_unit_id = l.academic_unit_id`), sehingga Kaprodi yang homebase-nya di Jurusan tetap terdeteksi jabatannya di dasbor dosen.
