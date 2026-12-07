# Spec: Cutover Penanda Tanda Tangan Bernomor, Pemetaan Slot Eksplisit, dan Peran Fungsional Dosen Generik

Status: ready-for-agent

## Problem Statement

Dalam pengelolaan **Tahapan Persetujuan Dokumen** dan **Penanda Sistem** di SIGNET saat ini, **Staff TU**, **Mahasiswa**, dan **Dosen** menghadapi empat hambatan operasional yang saling berkaitan:

1. **Ketergantungan ketat Penanda Sistem pada nama jabatan**:
   - Seluruh surat resmi bertahap saat ini memetakan posisi tanda tangan berdasarkan nama jabatan pada langkah persetujuan (seperti `{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{ttd_sekretaris_jurusan}}`, atau `{{ttd_dosen}}`). Akibatnya, ketika **Staff TU** mengubah personil atau mengganti pejabat struktural dengan **Dosen** non-struktural melalui **Ubah Alur**, penanda yang dicari sistem tidak lagi cocok dengan penanda yang tertulis pada berkas PDF sehingga pratinjau tanda tangan maupun pengesahan gagal.
2. **Ketidakmampuan mendukung multi-penandatangan Dosen dan peran fungsional yang sempit**:
   - Pada modal **Ubah Alur**, pilihan peran fungsional untuk menunjuk **Dosen** secara dinamis hanya tersedia sebagai satu opsi bernama `Dosen Pembimbing`, bukan opsi `Dosen` generik, sementara pada pembuatan/pengeditan master **Jenis Dokumen** opsi `Dosen` bahkan belum tersedia dan validasi jabatan ganda melarang penambahan lebih dari satu langkah `Dosen`.
   - Kalaupun lebih dari satu **Dosen** ditugaskan menandatangani satu dokumen yang sama, keduanya dipetakan ke satu token yang sama (`{{ttd_dosen}}`) sehingga terjadi bentrok lokasi tanda tangan.
3. **Risiko tanda tangan tertukar atau teks penanda mentah bocor ke surat final**:
   - Tanpa penyimpanan pemetaan slot penanda per langkah dan tanpa validasi ketat kecocokan 1-ke-1 antara jumlah/slot penanda pada berkas dengan langkah **Penandatangan**, penukaran urutan penandatangan dapat menempatkan tanda tangan di kotak yang salah, dan pengurangan penandatangan dapat menyisakan teks penanda mentah tercetak pada surat resmi yang sudah disahkan.
4. **Ketidakkonsistenan penanda pada jalur penandatangan tunggal dan hambatan Pengalihan ke Staff TU**:
   - **Tanda Tangan Mandiri** menggunakan `{{ttd_saya}}` sedangkan **Pengajuan Langsung ke Dosen** dan **Pengajuan Bebas Template** menggunakan `{{ttd_dosen}}`, padahal keduanya sama-sama jalur satu penandatangan. Selain itu, template persetujuan tugas akhir sebelumnya mencantumkan `{{ttd_saya}}` dan `{{ttd_dosen}}` sekaligus, dan dokumen yang berpindah lewat **Pengalihan ke Staff TU** membawa penanda `{{ttd_dosen}}` yang tidak cocok ketika **Staff TU** menyusun alur baru.

## Solution

Melakukan *cutover* standar **Penanda Sistem** tanda tangan secara menyeluruh di seluruh portal **Staff TU**, **Mahasiswa**, dan **Dosen**, menyimpan pemetaan slot penanda secara eksplisit pada setiap langkah **Penandatangan**, menegakkan validasi ketat 1-ke-1, serta menyederhanakan peran fungsional menjadi `Dosen` generik dalam cakupan jurusan induk (sesuai **ADR-0016** dan **GLOSSARY**):

1. **Standar Cutover Penanda Sistem Tanda Tangan**:
   - **Jalur persetujuan resmi bertahap** (**Jenis Dokumen**, **Rute Persetujuan Default**, **Tahapan Persetujuan Dokumen**, pengajuan **Mahasiswa**, pengajuan oleh **Staff TU**, serta pengajuan massal): seluruh template resmi dan validasi beralih penuh ke penanda bernomor **`{{ttd_1}}`, `{{ttd_2}}`, dst.** berdasarkan urutan langkah **Penandatangan** (langkah pemeriksaan **Staff TU** dan **Verifikator (ACC)** tidak memakai penanda tanda tangan).
   - **Jalur penandatangan tunggal** (**Tanda Tangan Mandiri** serta **Pengajuan Langsung ke Dosen** / **Pengajuan Bebas Template**, termasuk template persetujuan tugas akhir): dibakukan menjadi **`{{ttd}}`**, menggantikan `{{ttd_saya}}` dan `{{ttd_dosen}}` (memperbarui token pada **ADR-0013** dan **ADR-0015** tanpa mengubah kewajiban penanda tanda tangan, sifat opsional `{{qr_verifikasi}}`, privasi berkas mandiri, maupun penolakan *fallback* sudut).
   - **Jembatan Pengalihan ke Staff TU (ADR-0014)**: apabila dokumen ber-`{{ttd}}` dialihkan oleh **Dosen** ke antrean **Staff TU**, slot `{{ttd}}` tetap diterima sebagai slot tanda tangan yang sah pada **Ubah Alur** jika dokumen cukup disahkan oleh satu **Penandatangan** tanpa memaksa **Mahasiswa** mengedit ulang berkas.
2. **Pemetaan Slot Eksplisit (`signature_marker`) di Setiap Langkah Penandatangan**:
   - Setiap langkah bertipe tanda tangan pada **Rute Persetujuan Default** maupun **Tahapan Persetujuan Dokumen** menyimpan slot penandanya secara eksplisit.
   - Secara bawaan, sistem mengisi slot otomatis berurutan (`{{ttd_1}}`, `{{ttd_2}}`, dst.), namun **Staff TU** dapat menukar pasangan slot pada antarmuka pembuatan/pengeditan **Jenis Dokumen** maupun modal **Ubah Alur** apabila tata letak kotak tanda tangan pada berkas tidak mengikuti urutan langkah.
   - Pratinjau tanda tangan, penandatanganan satuan, dan penandatanganan massal (*bulk sign*) oleh **Dosen** membaca slot penanda langsung dari langkah aktif sehingga penempatan selalu presisi dan deterministik.
   - Halaman detail **Template Dokumen** bagi **Mahasiswa** menampilkan pasangan token penanda bernomor beserta label peran bawaannya (misalnya `{{ttd_1}}` `Kaprodi`, `{{ttd_2}}` `Kajur`) sehingga **Mahasiswa** tetap memahami makna setiap penanda di dalam template.
3. **Validasi Ketat Kecocokan 1-ke-1**:
   - Penyimpanan master **Jenis Dokumen** (terhadap berkas `.docx`) dan penerusan dokumen oleh **Staff TU** setelah pemeriksaan/**Ubah Alur** (terhadap berkas PDF) diblokir apabila jumlah/slot penanda pada berkas tidak cocok 1-ke-1 dengan langkah **Penandatangan**—baik ketika **Penandatangan** melebihi slot yang ada maupun ketika masih terdapat slot penanda yatim yang tidak terpakai (mencegah kebocoran teks mentah `{{ttd_N}}` pada surat resmi final).
4. **Penyederhanaan Peran Fungsional Menjadi `Dosen` Generik (Lingkup Jurusan)**:
   - Opsi peran fungsional pada **Ubah Alur** dan **Rute Persetujuan Default** disederhanakan menjadi **`Dosen`** saja (menggantikan `Dosen Pembimbing`), dapat ditambahkan lebih dari satu kali dalam satu alur (dikecualikan dari larangan jabatan ganda yang tetap berlaku bagi jabatan struktural), dapat berperan sebagai **Verifikator** maupun **Penandatangan**, dan daftar personil yang dapat dipilih **Staff TU** mencakup seluruh **Dosen** aktif dalam **Unit Akademik** jurusan induk.

## User Stories

### A. Pengelolaan Master Jenis Dokumen & Template Surat (Staff TU)

1. As a **Staff TU**, I want to select a generic `Dosen` role option alongside structural positions when building the **Rute Persetujuan Default** while creating or editing a **Jenis Dokumen**, so that I can model document workflows that require non-structural lecturers without locking them to a single hardcoded label.
2. As a **Staff TU**, I want the route builder on the **Jenis Dokumen** creation and edit screens to allow adding more than one `Dosen` step in the same route (whether as **Verifikator** or **Penandatangan**), while still rejecting duplicate structural positions such as two `Kaprodi` or two `Kajur` steps, so that multi-lecturer approval documents can be configured cleanly.
3. As a **Staff TU**, I want each `Tanda Tangan` step in the **Rute Persetujuan Default** to automatically receive a sequential numbered **Penanda Sistem** slot (`{{ttd_1}}`, `{{ttd_2}}`, `{{ttd_3}}`, and so on) while skipping `Periksa` (**Staff TU**) and `Verifikasi (ACC)` (**Verifikator**) steps, so that signature numbering always reflects actual signers without manual bookkeeping.
4. As a **Staff TU**, I want to see the assigned `{{ttd_N}}` slot badge/selector on each `Tanda Tangan` step card in the **Jenis Dokumen** route builder and be able to swap slots between signing steps, so that the default route accurately matches documents whose visual signature boxes do not follow signing order.
5. As a **Staff TU**, I want the **Jenis Dokumen** creation screen to automatically bind the locked direct-to-lecturer route (`review_scope = 'dosen'`) to the single `{{ttd}}` marker, so that direct lecturer templates follow the unified single-signer convention.
6. As a **Staff TU**, I want uploading a `.docx` template in **Jenis Dokumen** management to scan its `{{ttd_1}}`, `{{ttd_2}}`, ... (or `{{ttd}}` for direct-to-lecturer types) markers and immediately warn and block saving if the markers in the `.docx` do not match the signing steps 1-to-1 (either missing slots or unused orphan slots), so that mismatched official templates can never be published.
7. As a **Staff TU**, I want the helper text and placeholder examples on the **Jenis Dokumen** and **Template Surat** screens to reference `{{ttd_1}}`, `{{ttd_2}}` (and `{{ttd}}` for direct-to-lecturer routes) instead of obsolete role-based examples like `{{ttd_kajur}}`, so that administrative guidance matches the active standard.
8. As a **Staff TU**, I want the **Rute Persetujuan Default** to persist each signing step's explicit `signature_marker` in the database, so that every new submission inherits exact slot assignments automatically.

### B. Ubah Alur Dokumen & Validasi Penerusan (Staff TU)

9. As a **Staff TU**, I want the **Ubah Alur** modal on a queued document to offer all active structural positions in my parent jurusan plus a single generic `Dosen` functional option (replacing `Dosen Pembimbing`), so that I can assign any lecturer in my department to any verification or signing step.
10. As a **Staff TU**, I want selecting the `Dosen` option in **Ubah Alur** to open a searchable dropdown of all active **Dosen** within my parent **Unit Akademik** jurusan (including cross-prodi lecturers and secondary affiliations in the same jurusan, while excluding lecturers from other jurusans), so that lecturer selection respects department boundaries.
11. As a **Staff TU**, I want to be able to add multiple `Dosen` steps in **Ubah Alur**—for instance two or more signing lecturers or a mix of verifying and signing lecturers—each bound to a specific chosen **Dosen**, so that multi-lecturer documents such as thesis or jury approvals work without conflict.
12. As a **Staff TU**, I want the server-side **Ubah Alur** endpoint to reject any chosen **Dosen** outside the document's parent jurusan scope, so that department boundaries are enforced securely on the backend.
13. As a **Staff TU**, I want **Ubah Alur** to inspect the actual signature markers present in the document's active PDF and display a slot selector on each `Tanda Tangan` step (pre-filled automatically in order `{{ttd_1}}`, `{{ttd_2}}`, ...), so that I can see and adjust which signer stamps which signature box.
14. As a **Staff TU**, I want to swap the assigned `signature_marker` slots between two signing steps when I reorder signers in **Ubah Alur**, so that reordering approval sequence never causes a signer's signature to land in another person's signature box.
15. As a **Staff TU**, I want to replace a structural official (such as `Kaprodi`) with a generic `Dosen` in **Ubah Alur** while keeping the step bound to the existing `{{ttd_1}}` slot on the PDF, so that changing the person or role never forces the **Mahasiswa** to edit and re-upload the PDF.
16. As a **Staff TU**, I want the system to block saving/forwarding a document when the number of `Tanda Tangan` steps exceeds the signature slots available in the PDF (or when a signing step points to a marker absent from the PDF), so that documents never enter the signing queue only to fail with a missing-marker error later.
17. As a **Staff TU**, I want the system to block forwarding a document when the PDF contains unused orphan signature markers (such as `{{ttd_2}}` left unassigned after removing a signer), prompting me to upload a revised PDF or request a **Revisi Dokumen**, so that raw placeholder text never leaks onto an officially signed letter.
18. As a **Staff TU**, I want documents that originated from **Pengajuan Langsung ke Dosen** and were moved via **Pengalihan ke Staff TU** (carrying `{{ttd}}` in the PDF) to recognize `{{ttd}}` as a valid assignable slot in **Ubah Alur**, so that if only one official **Penandatangan** is required I can route it immediately without forcing the **Mahasiswa** to revise the file.
19. As a **Staff TU**, I want a redirected document carrying only `{{ttd}}` to still block forwarding if I configure two or more **Penandatangan** without first replacing the PDF with a file containing `{{ttd_1}}` and `{{ttd_2}}`, so that multi-signer redirected documents maintain strict 1-to-1 slot integrity.
20. As a **Staff TU**, I want any step in a **Rute Persetujuan Default** with role `Dosen` (whose specific lecturer is not yet chosen at submission time) to require me to pick a concrete **Dosen** before forwarding the document, so that no document is forwarded with an unassigned lecturer step.

### C. Pengajuan oleh Staff TU & Pengajuan Massal

21. As a **Staff TU**, I want creating a submission via **Ajukan Dokumen** to validate uploaded PDFs against the numbered `{{ttd_1}}`, `{{ttd_2}}`, ... slots derived from the configured signing steps (rather than position-name markers), so that staff-submitted documents work seamlessly with the new marker standard.
22. As a **Staff TU**, I want **Ajukan Dokumen** to allow selecting generic `Dosen` steps alongside structural positions and persist each signing step's explicit `signature_marker` when creating the document, so that staff-created documents follow the same signing contract as student submissions.
23. As a **Staff TU**, I want **Pengajuan Massal** to validate every uploaded PDF in the batch against the signing steps' `signature_marker` slots (`{{ttd_1}}`, `{{ttd_2}}`, ...) and save those `signature_marker` values onto every created document's **Tahapan Persetujuan Dokumen**, so that batch-created documents can be signed individually or in bulk without marker mismatches.

### D. Template Dokumen, Pengajuan, & Tanda Tangan Mandiri (Mahasiswa)

24. As a **Mahasiswa**, I want official templates downloaded from **Template Dokumen** for multi-step official workflows to contain `{{ttd_1}}`, `{{ttd_2}}`, ... (while retaining human-readable position/name captions below the signature area), so that my submitted PDF remains compatible even if **Staff TU** adjusts the signing personnel later.
25. As a **Mahasiswa**, I want the **Penanda Sistem** section on the **Detail Template Dokumen** page to display each numbered marker paired with its default role label (e.g., `{{ttd_1}}` `Kaprodi`, `{{ttd_2}}` `Kajur`), so that I clearly understand which signature box each numbered marker represents and know not to delete it.
26. As a **Mahasiswa**, I want submitting an official **Jenis Dokumen** to validate my uploaded PDF against its required `{{ttd_1}}`, `{{ttd_2}}`, ... markers (plus `{{nomor_surat}}` and `{{qr_verifikasi}}` as configured) and inherit the route's `signature_marker` values into my document's **Tahapan Persetujuan Dokumen**, so that missing markers are caught immediately before submission.
27. As a **Mahasiswa**, I want **Pengajuan Langsung ke Dosen**—both templated types such as thesis supervisor approval (`ACC-TA`) and **Pengajuan Bebas Template** (`Lainnya`)—to require only the single unified marker `{{ttd}}` (with `{{qr_verifikasi}}` optional on bebas template), so that I do not have to remember separate markers or deal with colliding `{{ttd_saya}}` and `{{ttd_dosen}}` tokens.
28. As a **Mahasiswa**, I want clear pre-upload guidance on **Pengajuan Bebas Template** telling me to place `{{ttd}}` in my PDF and immediate validation rejection if `{{ttd}}` is missing, so that my submission never fails when the **Dosen** opens the signature preview.
29. As a **Mahasiswa**, I want **Tanda Tangan Mandiri** to require `{{ttd}}` (replacing `{{ttd_saya}}`) while keeping `{{qr_verifikasi}}` optional and preserving strict privacy without corner-fallback stamping, so that all single-signer personal and direct submissions use one simple, memorable token.
30. As a **Mahasiswa**, I want uploading a PDF to **Tanda Tangan Mandiri** that omits `{{ttd}}` (or still uses the deprecated `{{ttd_saya}}`) to be rejected with a clear message instructing me to include `{{ttd}}`, so that the cutover is unambiguous.

### E. Penandatanganan Satuan, Bulk Sign, Pratinjau, & Tanda Tangan Mandiri (Dosen)

31. As a **Dosen**, I want the signature preview modal to render my specimen directly onto the coordinates of my active step's stored `signature_marker` (whether `{{ttd_1}}`, `{{ttd_2}}`, or `{{ttd}}`), so that the preview always matches the exact box assigned to me regardless of my job title or whether multiple lecturers sign the same document.
32. As a **Dosen**, I want signing an intermediate or final step on a single document to stamp my specimen onto my step's `signature_marker` without colliding with other signers' slots (and stamp `{{nomor_surat}}` and `{{qr_verifikasi}}` only at finalization per **ADR-0004**), so that multi-signer documents containing two or more **Dosen** or mixed officials finalize cleanly.
33. As a **Dosen**, I want **Tanda Tangan Massal** (*bulk sign*) to stamp my signature on each selected document using that document's active step `signature_marker`, so that bulk signing handles heterogeneous mixes of `{{ttd_1}}`, `{{ttd_2}}`, and `{{ttd}}` documents reliably in a single action.
34. As a **Dosen**, I want **Tanda Tangan Mandiri** in the Dosen portal to require `{{ttd}}` (replacing `{{ttd_saya}}`) with optional `{{qr_verifikasi}}`, stamping precisely on `{{ttd}}` without falling back to a page corner, so that my personal signing experience matches the unified `{{ttd}}` convention.
35. As a **Dosen**, I want redirecting a **Pengajuan Langsung ke Dosen** document (carrying `{{ttd}}`) via **Pengalihan ke Staff TU** to continue transferring cleanly to the **Staff TU** queue so **Staff TU** can bind `{{ttd}}` or request a revision as needed.

### F. Integritas Engine PDF, Template Fisik, & Seeder

36. As a system operator / developer, I want the PDF marker scanner and stamper engine to treat exact `{{ttd}}` identically to `{{ttd_1}}`, `{{ttd_2}}`, ... as valid signature markers (covering the marker text with white and placing the trimmed signature specimen on its coordinates rather than falling back to a page corner), so that `{{ttd}}` works reliably across all single-signer and redirected flows.
37. As a system operator / developer, I want all seeded **Jenis Dokumen**, **Rute Persetujuan Default**, **Tahapan Persetujuan Dokumen**, and generated physical PDF templates in storage to be migrated cleanly to `{{ttd_1}}`, `{{ttd_2}}`, `{{ttd}}`, explicit `signature_marker` values, and generic `Dosen` functional role labels, so that fresh installations and tests operate consistently under the cutover standard.

## Implementation Decisions

- **Perubahan Skema Basis Data dan Migrasi**:
  - Tambahkan kolom opsional `signature_marker VARCHAR(50) NULL` pada tabel `approval_routes` (**Rute Persetujuan Default**) dan `document_approval_steps` (**Tahapan Persetujuan Dokumen**), baik pada skema master maupun skrip migrasi inkremental yang idempoten.
  - Langkah bertipe `sign` menyimpan nilai eksplisit (`{{ttd_1}}`, `{{ttd_2}}`, ..., atau `{{ttd}}` untuk jalur penandatangan tunggal / pengalihan); langkah bertipe `verify` dan pemeriksaan `staff_tu` menyimpan `NULL`.
  - Seluruh data *seed* (`approval_routes`, `document_approval_steps`, `document_types.system_placeholders`, `document_template_versions.system_placeholders`) serta generator template PDF fisik diperbarui serentak ke `{{ttd_1}}`, `{{ttd_2}}`, `{{ttd}}` dan peran fungsional `Dosen` (menghapus `{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{ttd_saya}}`, `{{ttd_dosen}}`, dan label peran fungsional `Dosen Pembimbing`).
  - Template persetujuan tugas akhir (`ACC-TA`) pada jalur **Pengajuan Langsung ke Dosen** cukup mewajibkan satu penanda tanda tangan `{{ttd}}` (menghapus duplikasi penanda `{{ttd_saya}}` sebelumnya agar tidak bentrok).

- **Perbaikan Kontrak Engine PDF (Scanner & Stamper)**:
  - Pemindai penanda PDF mengubah token bawaan dari `{{ttd_saya}}` menjadi `{{ttd}}` dan memperbarui deteksi keberadaan penanda tanda tangan (`has_ttd`) agar mengenali baik kunci persis `ttd` maupun awalan `ttd_` (sebelumnya hanya memeriksa awalan `ttd_`).
  - Penempel tanda tangan PDF memperbarui penyaringan kunci penanda tanda tangan agar menyertakan kunci persis `ttd` selain awalan `ttd_`, sehingga `{{ttd}}` selalu diproses pada mode penempatan berbasis penanda (Mode A) dan tidak pernah jatuh ke mode sudut halaman (Mode B).
  - Kontrak pemindaian penanda tetap menolak berkas tanpa penanda tanda tangan wajib tanpa *fallback* sudut (selaras dengan **ADR-0013**, **ADR-0015**, dan **ADR-0016**).

- **Resolusi Penanda & Pemetaan Peran pada Lapisan Model Dokumen dan Jenis Dokumen**:
  - Hapus ketergantungan pada pemetaan penanda berbasis nama jabatan (`signatureMarkerForRole` / `TTD_MARKER_ROLE_MAP`) di seluruh jalur aktif.
  - Resolusi penanda wajib pada **Jenis Dokumen** mengembalikan `{{ttd}}` untuk jalur `langsung_dosen`, `SYS-LAINNYA-DOSEN`, dan `tanda_tangan_mandiri`, sedangkan untuk jalur `pejabat` membaca penanda dari versi template aktif atau dari kolom `signature_marker` langkah `sign` pada `approval_routes` (dengan urutan `{{ttd_1}}`, `{{ttd_2}}`, ...).
  - Resolusi aturan pengeditan untuk halaman **Detail Template Dokumen** **Mahasiswa** memetakan setiap `signature_marker` langkah `sign` dengan `role_label` langkahnya agar chip `token + role_label` tampil informatif (`{{ttd_1}}` `Kaprodi`, `{{ttd_2}}` `Kajur`, atau `{{ttd}}` `Dosen`).
  - Daftar posisi untuk dokumen unit pada model posisi mengganti peran fungsional tunggal `Dosen Pembimbing` menjadi `Dosen` (`is_functional = true`), sementara daftar opsi peran pada **Rute Persetujuan Default** menyertakan `Dosen` di samping daftar jabatan struktural.

- **Modul Jenis Dokumen & Template Surat (Staff TU)**:
  - Antarmuka *route builder* pembuatan dan pengeditan **Jenis Dokumen** menambahkan opsi `Dosen`, mengecualikan `Dosen` dari validasi jabatan ganda (sambil tetap melarang jabatan struktural ganda), serta menampilkan slot `signature_marker` pada tiap kartu langkah bertipe `Tanda Tangan` (auto-terisi `{{ttd_1}}`, `{{ttd_2}}`, ... dan dapat ditukar).
  - Validasi unggah `.docx` (di sisi klien maupun sisi server controller **Jenis Dokumen**) memeriksa kecocokan 1-ke-1 antara himpunan penanda tanda tangan pada berkas `.docx` (`{{ttd_1}}`, `{{ttd_2}}`, ... untuk jalur pejabat, atau `{{ttd}}` untuk jalur langsung ke dosen) dengan himpunan `signature_marker` langkah `Tanda Tangan` pada **Rute Persetujuan Default**, menolak baik slot yang kurang maupun slot yatim yang tidak terikat langkah mana pun.
  - Seluruh contoh teks penanda pada formulir **Jenis Dokumen** dan **Template Surat** diperbarui dari penanda jabatan ke `{{ttd_1}}`, `{{ttd_2}}`, dan `{{ttd}}`.

- **Modul Antrean Dokumen, Ubah Alur, & Pengalihan ke Staff TU**:
  - Controller detail antrean memindai penanda tanda tangan yang benar-benar ada pada berkas PDF versi aktif (`{{ttd}}`, `{{ttd_1}}`, `{{ttd_2}}`, ...) dan meneruskannya ke antarmuka **Ubah Alur** bersama `signature_marker` tiap langkah.
  - Modal **Ubah Alur** menyederhanakan deteksi peran fungsional menjadi `Dosen` (menggantikan pengecekan `pembimbing`/`penguji`), mengizinkan penambahan lebih dari satu langkah `Dosen` dengan pemilih personil dari daftar **Dosen** aktif jurusan induk, serta menyediakan pemilih slot `signature_marker` pada tiap langkah `Tanda Tangan` dengan pengisian otomatis berurutan.
  - Controller aksi **Ubah Alur** memvalidasi: (a) personil `Dosen` terpilih wajib berada dalam daftar **Dosen** aktif jurusan induk, (b) setiap langkah `sign` wajib memiliki `signature_marker` yang unik dan benar-benar terdeteksi pada berkas PDF aktif, (c) tidak boleh ada langkah `sign` tanpa slot maupun slot penanda tanda tangan yatim pada PDF yang tidak terikat ke langkah `sign` mana pun (pada penerusan dokumen oleh **Staff TU**), serta (d) untuk dokumen hasil **Pengalihan ke Staff TU** yang memuat `{{ttd}}`, slot `{{ttd}}` sah diikat ke satu langkah `sign`.
  - Penerusan dokumen oleh **Staff TU** juga menolak langkah `Dosen` yang belum memiliki `approver_user_id` konkret (misalnya diwariskan dari **Rute Persetujuan Default** yang memakai peran `Dosen`).

- **Modul Pengajuan (Mahasiswa, Staff TU, & Pengajuan Massal) dan Tanda Tangan Mandiri**:
  - Pengajuan **Mahasiswa** (jalur resmi, `langsung_dosen`, dan **Pengajuan Bebas Template**), **Ajukan Dokumen** oleh **Staff TU**, dan **Pengajuan Massal** memvalidasi berkas PDF terhadap himpunan penanda dari langkah `sign` (`{{ttd_1}}`, `{{ttd_2}}`, ... atau `{{ttd}}`) dan menyalin `signature_marker` setiap langkah ke `document_approval_steps` saat pembuatan dokumen.
  - Pada **Ajukan Dokumen** dan **Pengajuan Massal**, skrip klien dan model penghitung penanda tidak lagi bergantung pada atribut penanda per jabatan, melainkan menghasilkan/membaca `signature_marker` per langkah `sign`.
  - Layanan dan controller **Tanda Tangan Mandiri** (portal **Mahasiswa** dan **Dosen**) beralih total dari `{{ttd_saya}}` ke `{{ttd}}` baik pada pemindaian, validasi penolakan `422`, penempelan PDF, maupun seluruh teks panduan antarmuka.

- **Modul Penandatanganan & Pratinjau Dosen (Satuan & Bulk Sign)**:
  - Layanan alur kerja dokumen (`DocumentWorkflow`) memuat kolom `signature_marker` dari langkah aktif saat membuat pratinjau tanda tangan maupun mengeksekusi penandatanganan (langkah antara maupun final, baik satuan maupun massal).
  - Layanan penempelan dokumen (`DocumentStampingService`) menerima `signature_marker` secara langsung dari langkah aktif alih-alih menurunkannya dari `role_label`, sehingga pratinjau, single sign, dan bulk sign beroperasi pada satu jalur deterministik yang identik.

## Testing Decisions

- **Prinsip Pengujian yang Baik**:
  - Pengujian hanya memverifikasi **perilaku eksternal yang dapat diamati**: respons HTTP/JSON dan HTML controller, baris data aktual pada basis data PostgreSQL nyata (termasuk `signature_marker` dan `role_label`), penegakan penolakan validasi sisi server, serta posisi/keberadaan spesimen pada berkas PDF nyata hasil pemindaian dan penempelan engine PDF—bukan mengunci detail implementasi internal.
  - Seluruh pengujian wajib membersihkan data transaksional sementara dan berkas sementara yang dihasilkan agar basis data tetap bersih.

- **Seam dan Modul yang Akan Diuji**:
  1. **Seam Utama — Eksekusi Controller & Workflow Terisolasi terhadap PostgreSQL + Engine PDF Nyata**:
     - **Master Jenis Dokumen**: pembuatan dan pengeditan jenis dokumen dengan satu atau lebih langkah `Dosen` (tanpa ditolak sebagai jabatan ganda), penolakan jabatan struktural ganda, penyimpanan `signature_marker` (`{{ttd_1}}`, `{{ttd_2}}`), penolakan 1-ke-1 mismatch `.docx` (kurang slot maupun slot yatim), serta jalur `langsung_dosen` ber-`{{ttd}}`.
     - **Pengajuan Mahasiswa, Pengajuan Staff TU, & Pengajuan Massal**: validasi PDF terhadap `{{ttd_1}}`/`{{ttd_2}}` dan `{{ttd}}` (termasuk `ACC-TA` & **Pengajuan Bebas Template**), penolakan PDF dengan token lama (`{{ttd_kaprodi}}`, `{{ttd_dosen}}`), serta pewarisan `signature_marker` ke `document_approval_steps`.
     - **Ubah Alur, Pengalihan ke Staff TU, & Penandatanganan (Pratinjau, Single Sign, Bulk Sign)**: pemilihan satu atau beberapa `Dosen` dalam lingkup jurusan induk (dan penolakan `Dosen` lintas jurusan), penukaran slot `signature_marker`, pemblokiran penerusan ketika slot kurang atau tersisa slot yatim, penerimaan slot `{{ttd}}` pada dokumen hasil **Pengalihan ke Staff TU** untuk satu penandatangan (dan penolakan jika butuh 2+ penandatangan tanpa revisi PDF), serta verifikasi berkas PDF hasil pratinjau, single sign, dan bulk sign benar-benar menempel tepat pada koordinat slot yang ditetapkan (diverifikasi ulang lewat pemindai PDF nyata).
     - **Tanda Tangan Mandiri (Mahasiswa & Dosen)**: validasi kewajiban `{{ttd}}`, penolakan PDF tanpa `{{ttd}}` atau yang masih memakai `{{ttd_saya}}`, sifat opsional `{{qr_verifikasi}}`, dan verifikasi PDF hasil akhir menempel tepat pada koordinat `{{ttd}}` tanpa *fallback* sudut.
  2. **Seam Pendukung — Kontrak Render Tampilan & Integritas Template/Seeder Fisik**:
     - Verifikasi output HTML halaman **Detail Template Dokumen** **Mahasiswa** (chip `{{ttd_1}}` + label peran), form **Jenis Dokumen** (opsi `Dosen` dan badge slot), modal **Ubah Alur** (`Dosen` tanpa `Dosen Pembimbing`), panduan UI `{{ttd}}` pada **Tanda Tangan Mandiri** dan **Pengajuan Bebas Template**, serta integritas seluruh berkas template PDF fisik hasil generator dan data *seeder*.

- **Prior Art di Repositori**:
  - Eksekusi controller/workflow terisolasi terhadap PostgreSQL nyata mengikuti pola `IsolatedPhpRunner`, `TestDbCleanup`, `StaffQueueGuardsChangeRouteAndWorkflowIntegrityTest`, `StaffBatchSubmissionFlowAndScopeTest`, dan `DosenActionSigningCredentialTest`.
  - Pengujian kontrak render tampilan dan integritas template/seeder mengikuti pola `StaffDocumentTypeValidationAndMismatchTest`, `MahasiswaTemplateDetailRulesAndStepperTest`, `OfficialPnjDocumentTemplatesIntegrityTest`, dan `DocumentTemplatesAndApprovalRoutesSeederTest`.

## Out of Scope

- Dukungan transisi/kompatibilitas mundur untuk penanda lama berbasis jabatan (`{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{ttd_sekjur}}`), `{{ttd_saya}}`, maupun `{{ttd_dosen}}` (keputusan yang disepakati adalah *cutover* penuh sesuai **ADR-0016**).
- Perluasan cakupan pemilihan **Dosen** oleh **Staff TU** ke lintas jurusan (cakupan tetap dibatasi pada **Dosen** aktif dalam jurusan induk sesuai **ADR-0010**, **ADR-0013**, dan **ADR-0016**).
- Perubahan modul **Master Admin**, layanan publik **Verifikasi Dokumen**, **Tiket Permintaan Dosen**, serta prosedur/view PL/pgSQL yang tidak memproses penanda tanda tangan.
- Penambahan fitur konversi otomatis DOCX-ke-PDF di sisi server atau penempatan tanda tangan secara visual *drag-and-drop* berbasis koordinat manual.

## Further Notes

- Seluruh keputusan arsitektural pada spesifikasi ini telah didokumentasikan secara resmi pada **ADR-0016** (*Penanda Tanda Tangan Bernomor, Pemetaan Slot Eksplisit, dan Peran Fungsional Dosen Generik*), dengan catatan lintas-referensi pembaruan token pada **ADR-0013** dan **ADR-0015** serta penyelarasan istilah **Dosen** pada **GLOSSARY**.
- Karena ini merupakan *cutover* penuh di lintas modul, urutan eksekusi implementasi yang disarankan adalah: (1) migrasi skema & *seeder* + engine PDF (`{{ttd}}` & `{{ttd_*}}`), (2) lapisan model & layanan inti (`DocumentType`, `Position`, `Document`, `DocumentWorkflow`, `DocumentStampingService`, `SelfSignService`), (3) modul **Staff TU** (**Jenis Dokumen**, **Antrean/Ubah Alur**, **Ajukan Dokumen**, **Pengajuan Massal**, **Template Surat**), (4) modul **Mahasiswa** & **Dosen**, dan (5) regenerasi template PDF fisik serta pembaruan penuh seluruh suite pengujian.
