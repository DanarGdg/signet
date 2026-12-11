# Spec: Penyempurnaan Isolasi Antrean Staff TU, UX Pemeriksaan Berkas, Pratinjau Tanda Tangan Parsial, Penyatuan Notifikasi Dosen, dan Reset PIN Master Admin

Status: done

## Problem Statement

Dalam operasional harian SIGNET lintas peran (**Staff TU**, **Dosen**, **Mahasiswa**, dan **Master Admin**), terdapat enam celah operasional dan pengalaman pengguna yang perlu diselesaikan secara serentak:

1. **Dokumentasi, konsistensi seeder, dan kejelasan status Staff TU Keuangan**:
   - Keberadaan **Staff TU Keuangan** (`Admin Keuangan`) pada **Unit Akademik** Jurusan TIK belum terdokumentasi sebelumnya di `GLOSSARY.md` maupun ADR, serta pengecekan kategori layanannya di beberapa bagian masih bercampur dengan teks *hardcoded* dan memicu kebingungan apakah akun seeder-nya merupakan peran resmi atau residu fiktif.
2. **Bocornya isolasi antrean dan aksi antara Staff TU Jurusan dan Staff TU Program Studi**:
   - Saat ini **Staff TU Jurusan** dapat melihat dan memproses (meneruskan, menolak/meminta revisi, mengubah alur, mengunggah perbaikan, serta mempratinjau/mengunduh berkas antrean) seluruh pengajuan berlingkup `prodi` dari program studi di bawah jurusannya. Selain mencampur kewenangan tingkat jurusan dan prodi, berkas hasil **Pengalihan ke Staff TU** dari **Dosen** juga tampil ganda pada antrean prodi sekaligus jurusan.
3. **Beban visual dan friksi alur pada halaman verifikasi berkas Staff TU**:
   - Kartu **Kriteria Kelayakan Berkas Awal** saat ini selalu tampil permanen di badan halaman detail pemeriksaan, membuat tombol **Teruskan** berada dalam kondisi nonaktif hingga 3 kotak centang diisi, sekaligus ikut memblokir tombol **Ubah Alur** sebelum kelayakan dicentang. Selain itu, alur simpan pada modal **Ubah Alur** otomatis memaksa membuka modal **Teruskan**, dan modal **Tolak/Revisi** bergantung pada kotak centang inline tersebut.
4. **Ketidaksinkronan pratinjau dokumen multi-penandatangan pada halaman detail**:
   - Ketika sebuah dokumen membutuhkan dua atau lebih **Penandatangan** dan penandatangan pertama telah membubuhkan **Tanda Tangan Digital**, berkas PDF bertanda tangan parsial sebenarnya sudah dibuat oleh sistem dan tampil di modal pratinjau tanda tangan **Dosen** berikutnya. Namun, halaman detail **Dosen**, **Mahasiswa**, dan antrean **Staff TU** tetap menampilkan berkas draf lama tanpa tanda tangan penandatangan pertama karena memaksa pemuatan versi draf awal.
5. **Fragmentasi antarmuka Notifikasi peran Dosen**:
   - Peran **Dosen** masih memakai laci samping (*slide-over drawer*) notifikasi tersendiri yang berbeda dari dropdown lonceng standar milik **Mahasiswa**, **Staff TU**, dan **Master Admin**. Laci khusus tersebut tidak menyediakan tombol tandai dibaca per item dan me-hardcode tautan tujuan aksi, sehingga pengalaman **Notifikasi** tidak konsisten lintas peran.
6. **Tidak adanya pemulihan lupa PIN pada Kredensial Penandatanganan**:
   - SIGNET tidak memiliki layanan email pemulihan OTP, sehingga **Mahasiswa** atau **Dosen** yang lupa PIN 6 digit **Kredensial Penandatanganan** tidak dapat mengubah PIN (karena formulir mewajibkan PIN lama) maupun menandatangani dokumen. Bahkan halaman pengaturan PIN **Dosen** masih menampilkan tombol tiruan *"Atur Ulang Lewat Email"* yang hanya memunculkan dialog `alert()` palsu, sementara **Master Admin** belum memiliki fitur **Reset PIN**.

## Solution

Menyelesaikan keenam permasalahan secara terpadu dengan menyelaraskan aturan domain (**GLOSSARY**, **ADR-0018**, dan **ADR-0019**):

1. **Penegasan Status Resmi Staff TU Keuangan & Seeder JTIK**:
   - Menetapkan **Staff TU Keuangan** (`Admin Keuangan`) sebagai kategori layanan resmi **Staff TU** tingkat jurusan (dipertahankan pada data *seed* Jurusan TIK, baik *seed* lengkap maupun *seed* master) dengan lingkup antrean sama dengan **Staff TU Jurusan** (`review_scope = 'jurusan'`) tanpa kewenangan pengelolaan master **Jenis Dokumen**, serta menghilangkan sisa ketergantungan *hardcoded* yang tidak konsisten pada lapisan aplikasi.
2. **Isolasi Ketat Antrean dan Interaksi Aksi Staff TU (ADR-0018)**:
   - Memperketat **Lingkup Pemeriksaan** pada **Antrean Dokumen**, metrik dashboard antrean, dropdown filter **Jenis Dokumen** antrean, detail pemeriksaan, pratinjau/unduh berkas berstatus antrean, serta seluruh aksi mutasi (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`, `Unggah Perbaikan`) agar **Staff TU Jurusan** (termasuk **Staff TU Keuangan**) hanya mengakses dokumen berlingkup `jurusan` dan **Staff TU Program Studi** hanya mengakses dokumen berlingkup `prodi` milik prodinya sendiri.
   - Dokumen hasil **Pengalihan ke Staff TU** diarahkan secara eksklusif ke satu tingkat antrean saja: ke **Staff TU Program Studi** asal mahasiswa (jika **Subjek Pemohon** adalah **Mahasiswa**) atau ke **Staff TU Jurusan** (jika **Subjek Pemohon** adalah **Dosen** atau **Unit Kelembagaan**).
   - Tetap mempertahankan cakupan lintas prodi dalam jurusan induk pada **Buku Besar Arsip** (status `waiting_signature`, `signed`, `rejected`, `withdrawn`), **Tiket Permintaan Dosen**, dan **Pengajuan Atas Nama** sesuai **ADR-0013**.
3. **Pemindahan Kriteria Kelayakan Berkas Awal ke Modal Teruskan & Pembebasan Ubah Alur**:
   - Menghapus kartu inline **Kriteria Kelayakan Berkas Awal** dari badan halaman detail pemeriksaan **Staff TU** dan memindahkan seluruh 3 kotak centang kriteria beserta catatan pemeriksa ke dalam modal konfirmasi **Teruskan**.
   - Tombol utama **Teruskan ke {Pejabat Berikutnya}** di halaman detail selalu aktif; saat ditekan, modal konfirmasi muncul dan tombol kirim **Teruskan** di dalam modal baru aktif setelah seluruh 3 kriteria dicentang (dan konfirmasi kelayakan dikirim serta dicatat ke server/**Log Audit**).
   - Tombol **Ubah Alur** pada kartu *Alur dokumen* langsung membuka modal **Ubah Alur** tanpa syarat checklist; setelah **Simpan Alur**, modal tertutup kembali ke halaman detail. Tautan **Ubah alur** di dalam modal **Teruskan** tetap dipertahankan. Modal **Tolak/Revisi** tidak lagi bergantung pada auto-fill checklist.
4. **Pratinjau & Unduh Dokumen Terkini (Tanda Tangan Parsial) di Seluruh Halaman Detail**:
   - Mengubah sumber pratinjau dan unduh bawaan pada seluruh halaman detail (**Dosen**, **Mahasiswa**, dan **Staff TU**) agar menampilkan berkas terkini (termasuk PDF bertanda tangan parsial dari penandatangan pertama) secara langsung tanpa menambah baris baru di tabel **Versi Berkas**.
   - Ketika dokumen berada pada kondisi bertanda tangan parsial (sudah ada minimal satu **Tanda Tangan Digital** namun belum final), pemilih **Versi Berkas** menampilkan opsi bawaan **`Dokumen Terkini (Tanda Tangan Parsial)`** yang terpilih pertama kali, sembari tetap menyediakan daftar versi draf sebelumnya (`Versi 1`, `Versi 2`, dst.) untuk perbandingan.
5. **Penyatuan Antarmuka Notifikasi Dosen ke Dropdown Lonceng Topbar**:
   - Menghapus komponen laci notifikasi khusus **Dosen** sepenuhnya sehingga keempat peran (**Mahasiswa**, **Dosen**, **Staff TU**, dan **Master Admin**) memakai satu komponen dropdown lonceng topbar terpadu beserta fitur tandai dibaca per item, tandai semua dibaca, dan navigasi otomatis mengikuti `target_url` dari API **Notifikasi**.
6. **Reset PIN Kredensial Penandatanganan oleh Master Admin (ADR-0019)**:
   - Menambahkan aksi **Reset PIN** pada halaman manajemen pengguna **Mahasiswa** dan **Dosen** di portal **Master Admin** (tombol aktif saat pengguna sudah mengatur PIN dan nonaktif dengan keterangan *"PIN belum diatur"* saat belum diatur) dengan modal konfirmasi.
   - Aksi **Reset PIN** mengosongkan hash PIN (`pin_hash = NULL`) pada **Kredensial Penandatanganan** tanpa menghapus gambar spesimen tanda tangan, mencatat entri **Log Audit** (`master_admin.user_pin_reset`), dan mengirim **Notifikasi** in-app ke pengguna terkait agar segera mengatur ulang PIN baru.
   - Menghapus tombol tiruan *"Atur Ulang Lewat Email"* beserta dialog `alert()` palsu di halaman pengaturan PIN **Dosen**, serta menampilkan panduan konsisten *"Lupa PIN? Hubungi Master Admin untuk melakukan reset PIN Anda."* di halaman pengaturan PIN **Mahasiswa** dan **Dosen**.

## User Stories

### A. Staff TU Keuangan & Data Seeder JTIK

1. As a **Master Admin**, I want the seeded **Staff TU Keuangan** (`Admin Keuangan`) account in Jurusan TIK to remain present and cleanly modeled as an official Jurusan-level **Staff TU** service category (rather than hardcoded ad-hoc logic), so that JTIK financial administration staff are represented consistently across fresh installations and user management.
2. As a **Staff TU Keuangan** in Jurusan TIK, I want my operational queue access to follow the same strict Jurusan scope (`review_scope = 'jurusan'`) as **Staff TU Jurusan**, so that I can inspect and process Jurusan-level submissions cleanly without seeing Prodi-level queues.
3. As a **Staff TU Keuangan**, I want master **Jenis Dokumen** management to remain hidden from my sidebar and blocked at the backend, so that document template governance stays exclusively with non-Keuangan **Staff TU Jurusan**.
4. As a developer or maintainer, I want **Staff TU Keuangan** to be defined canonically in the domain glossary and ADR and verified via structured service-category checks without scattered hardcoded fallback strings, so that future changes do not accidentally delete or misclassify it.

### B. Isolasi Ketat Antrean & Interaksi Aksi Staff TU (Jurusan vs Program Studi)

5. As a **Staff TU Jurusan**, I want my **Antrean Dokumen** list to display only documents whose **Lingkup Pemeriksaan** is `jurusan` within my **Unit Akademik** jurusan, so that my queue is never cluttered with `prodi`-scoped student submissions.
6. As a **Staff TU Jurusan**, I want my dashboard queue metrics, pending counters, oldest-queue widgets, and queue **Jenis Dokumen** filter dropdown to reflect only `jurusan`-scoped documents, so that my operational statistics accurately measure Jurusan workload.
7. As a **Staff TU Jurusan**, I want direct URL access to a `prodi`-scoped document's queue detail page or detail API while the document is still in queue (`submitted`, `checking_staff`, `revision_needed`) to be rejected with HTTP `403`, so that strict scope boundaries cannot be bypassed via URL manipulation.
8. As a **Staff TU Jurusan**, I want all mutation actions (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`, and `Unggah Perbaikan`) on a `prodi`-scoped document to be rejected with HTTP `403`, so that Jurusan staff cannot interfere with Prodi verification workflows.
9. As a **Staff TU Jurusan**, I want preview and download endpoints for a `prodi`-scoped document that is still in queue (`submitted`, `checking_staff`, `revision_needed`) to be rejected with HTTP `403`, so that even read-only file inspection respects strict queue isolation.
10. As a **Staff TU Program Studi**, I want my **Antrean Dokumen** list, dashboard counters, and filter dropdown to display only `prodi`-scoped documents whose **Subjek Pemohon** belongs to my own program studi, so that I only process submissions belonging to my study program.
11. As a **Staff TU Program Studi**, I want any attempt to view detail, preview, download, or run verification actions on a `jurusan`-scoped document or another program studi's queued document to be rejected with HTTP `403`, so that cross-unit and cross-level isolation is symmetric and airtight.
12. As a **Dosen** performing **Pengalihan ke Staff TU** on a **Mahasiswa** submission from **Pengajuan Langsung ke Dosen**, I want the redirected document to enter exclusively the queue of the student's **Staff TU Program Studi** (and NOT appear in the **Staff TU Jurusan** queue), so that only one administrative unit owns the redirected file.
13. As a **Dosen** performing **Pengalihan ke Staff TU** on a submission whose **Subjek Pemohon** is a **Dosen** or **Unit Kelembagaan**, I want the redirected document to enter exclusively the **Staff TU Jurusan** queue of the parent jurusan (and NOT appear in any Prodi queue), so that institutional/lecturer redirected requests are handled at the department level without duplication.
14. As a **Staff TU Jurusan**, I want **Buku Besar Arsip** (for statuses `waiting_signature`, `signed`, `rejected`, and `withdrawn`, including archive preview and download), **Tiket Permintaan Dosen**, and **Pengajuan Atas Nama** / batch submission to retain their cross-prodi parent-jurusan scope per **ADR-0013**, so that department-level archive oversight and lecturer letter services continue operating smoothly.
15. As a **Staff TU Program Studi**, I want **Buku Besar Arsip** (own prodi for **Mahasiswa** applicants, parent jurusan for **Dosen**/**Unit Kelembagaan** applicants), **Tiket Permintaan Dosen**, and **Pengajuan Atas Nama** to continue working identically to **ADR-0013**, so that tightening queue isolation does not regress other Staff TU workflows.

### C. UX Pemeriksaan Berkas: Kriteria Kelayakan di Modal Teruskan & Ubah Alur

16. As a **Staff TU** opening the document verification detail page, I want the **Kriteria Kelayakan Berkas Awal** card removed from the main page layout, so that the document preview, metadata, and **Tahapan Persetujuan Dokumen** timeline are cleaner and easier to scan.
17. As a **Staff TU**, I want the primary forward button (`Teruskan ke {Pejabat Berikutnya}`) in the sticky decision bar to be enabled immediately without having to pre-check an inline form, so that I can initiate forwarding smoothly as soon as I finish reviewing the PDF.
18. As a **Staff TU**, I want clicking the forward button (`Teruskan ke {Pejabat Berikutnya}`) to open the forward confirmation popup containing the route summary, the 3 mandatory **Kriteria Kelayakan Berkas Awal** checkboxes with live completion counter (`0/3` to `3/3`), and the optional inspector note field, so that verification sign-off happens right at the moment of decision.
19. As a **Staff TU**, I want the submit button (`Teruskan`) inside the forward confirmation popup to remain disabled until all 3 **Kriteria Kelayakan Berkas Awal** checkboxes are checked, so that I cannot forward an unverified document accidentally.
20. As a **Staff TU**, I want the backend forward action to validate that the eligibility criteria confirmation was submitted and record the eligibility confirmation (along with any inspector note) in the **Log Audit**, so that compliance verification is enforced server-side and auditable.
21. As a **Staff TU**, I want clicking **Ubah Alur** on the *Alur dokumen* card to open the **Ubah Alur** modal directly without requiring **Kriteria Kelayakan Berkas Awal** to be checked first, so that I can adjust approvers, signers, or marker slots freely while preparing the document.
22. As a **Staff TU**, I want saving changes in the **Ubah Alur** modal (**Simpan Alur**) to update the detail page timeline and forward button label and close the modal back to the detail page without auto-opening the **Teruskan** modal, so that I can continue reviewing or upload a revised PDF before deciding to forward.
23. As a **Staff TU**, I want the **Ubah alur** shortcut link inside the **Teruskan** modal to remain available, so that if I notice a routing issue right before forwarding I can jump straight to **Ubah Alur**.
24. As a **Staff TU**, I want opening the **Tolak Dokumen / Minta Revisi** modal to work cleanly without depending on removed inline checklist elements, allowing me to type the rejection or revision reason directly without JavaScript errors.

### D. Pratinjau & Unduh Dokumen Bertanda Tangan Parsial (Multi-Penandatangan)

25. As a **Dosen** who is the second (or subsequent) **Penandatangan** on a multi-signer document, I want the embedded PDF preview on the document detail page to display the latest partially-signed PDF showing the first signer's **Tanda Tangan Digital** by default, so that what I see on the detail page matches the signing preview modal before I sign.
26. As a **Mahasiswa** tracking my submitted multi-signer document, I want the embedded PDF preview and download action on my document detail page to display and download the latest partially-signed PDF once the first signer has signed, so that I can see tangible signing progress in real time.
27. As a **Staff TU** viewing a multi-signer document in progress (waiting for the second signer), I want the embedded PDF preview and download action on both queue/archive detail and my-submissions detail pages to show the latest partially-signed PDF by default, so that all portals present a single consistent document state.
28. As any authorized viewer (**Dosen**, **Mahasiswa**, or **Staff TU**) inspecting a document that is currently partially signed, I want the **Versi Berkas** dropdown on the detail page to appear with **`Dokumen Terkini (Tanda Tangan Parsial)`** selected by default while still listing earlier uploaded draft versions (`Versi 1`, `Versi 2`, etc.), so that I can switch back to inspect original drafts whenever needed.
29. As a system maintainer, I want intermediate signatures to continue updating the active document file without inserting intermediate rows into the **Versi Berkas** revision history table, so that **Versi Berkas** stays cleanly scoped to draft revisions and the final legalized document.
30. As any authorized viewer selecting a specific historical draft version (`?v=N`) from the **Versi Berkas** dropdown, I want the preview and download endpoints to still serve that exact historical **Versi Berkas** file, so that full version traceability is preserved.

### E. Penyatuan Antarmuka Notifikasi Dosen

31. As a **Dosen**, I want clicking the notification bell in the topbar to open the exact same compact dropdown popover used by **Mahasiswa**, **Staff TU**, and **Master Admin**, so that the notification experience is uniform across the entire application.
32. As a **Dosen**, I want each unread notification item in the bell dropdown to provide a per-item **"Tandai dibaca"** button alongside **"Tandai semua dibaca"**, so that I can clear individual alerts without dismissing every unread item at once.
33. As a **Dosen**, I want clicking an unread notification item or its **"Lihat Detail"** link to mark that notification as read via the shared API and navigate to the API-provided `target_url`, so that badge counts update accurately and deep links work for every notification type.
34. As a maintainer, I want the obsolete Dosen-only notification drawer markup, stylesheet, script, and layout toggle flag removed cleanly, so that all four roles share a single maintained notification UI.

### F. Reset PIN Kredensial Penandatanganan oleh Master Admin

35. As a **Master Admin**, I want to see a **Reset PIN** action button on every user row in the **Mahasiswa** and **Dosen** user management tables, so that I can assist users who forgot their 6-digit signing PIN.
36. As a **Master Admin**, I want the **Reset PIN** button to be enabled when the user has an active PIN configured (`has_pin = true`) and disabled with a clear tooltip/indicator (*"PIN belum diatur"*) when the user has not set a PIN yet, so that I immediately know each user's PIN status and cannot trigger redundant resets.
37. As a **Master Admin**, I want clicking **Reset PIN** to open a confirmation modal clearly stating the user's name and explaining that their PIN will be cleared while their signature specimen remains intact, so that accidental resets are prevented.
38. As a **Master Admin**, I want confirming **Reset PIN** to clear only `pin_hash` to `NULL` (leaving `signature_image` untouched), record an immutable **Log Audit** entry (`master_admin.user_pin_reset`), and send an in-app **Notifikasi** to the affected user, so that the action is secure, privacy-preserving, and auditable.
39. As a **Master Admin**, I want the backend **Reset PIN** endpoint to enforce Master Admin authorization, CSRF protection, and reject non-`mahasiswa`/non-`dosen` target roles (such as `staff_tu` or `master_admin`) as well as users who do not currently have a PIN set, so that role boundaries and invariants are enforced server-side.
40. As a **Mahasiswa** or **Dosen** whose PIN was reset by **Master Admin**, I want to receive an in-app **Notifikasi** informing me that my signing PIN has been reset and directing me to the PIN settings page, so that I know to set a new PIN right away.
41. As a **Mahasiswa** or **Dosen** whose PIN was reset (`pin_hash = NULL`), I want opening the PIN settings page or attempting to sign a document to automatically treat my account as needing a new 6-digit PIN setup (without asking for the forgotten old PIN) while keeping my previously uploaded signature specimen ready, so that I can resume signing smoothly without re-uploading my signature.
42. As a **Dosen** visiting the PIN security settings page, I want the fake *"Atur Ulang Lewat Email"* button and dummy browser alert removed and replaced with clear guidance (*"Lupa PIN? Hubungi Master Admin untuk melakukan reset PIN Anda."*), so that I am never misled by a non-functional email recovery flow.
43. As a **Mahasiswa** visiting the PIN security settings page, I want to see the same clear guidance (*"Lupa PIN? Hubungi Master Admin untuk melakukan reset PIN Anda."*) when I already have a PIN configured, so that recovery instructions are consistent for both signing roles.

## Implementation Decisions

- **Status Resmi Staff TU Keuangan dan Data Seeder (ADR-0018)**:
  - Pertahankan akun seeder **Staff TU Keuangan** (`Admin Keuangan`) pada **Unit Akademik** Jurusan TIK (baik pada skrip *seed* lengkap maupun *seed* master) serta pengelolaan slot `Admin Keuangan` pada modul **Master Admin** (maksimal satu per jurusan).
  - Konsolidasikan pengecekan kategori layanan **Staff TU** pada lapisan model/helper terpusat agar tidak ada lagi pengecekan string ad-hoc yang tersebar atau label residu fiktif pada tampilan alur pengajuan **Mahasiswa**/**Dosen**.
  - **Lingkup Pemeriksaan** tetap menggunakan 4 nilai (`prodi`, `jurusan`, `none`, `dosen`) tanpa menambahkan nilai `keuangan` baru. **Staff TU Keuangan** menggunakan predikat antrean yang sama dengan **Staff TU Jurusan** (`review_scope = 'jurusan'`) sambil tetap dikecualikan dari menu dan endpoint pengelolaan master **Jenis Dokumen**.

- **Isolasi Ketat Antrean dan Aksi Staff TU (ADR-0018)**:
  - Perbarui predikat lingkup pemeriksaan pada lapisan model dokumen sehingga **Staff TU Jurusan** (termasuk **Staff TU Keuangan**) hanya mencocokkan dokumen berlingkup `jurusan` (termasuk jenis dokumen global berlingkup `jurusan`) dalam jurusannya, dan tidak lagi mencocokkan dokumen berlingkup `prodi`.
  - Perbarui aturan pencocokan dokumen hasil **Pengalihan ke Staff TU** (`route_type = 'pejabat'` dengan `review_scope = 'dosen'`): untuk **Staff TU Program Studi**, cocokkan hanya apabila **Subjek Pemohon** adalah **Mahasiswa** dari program studi miliknya; untuk **Staff TU Jurusan**, cocokkan hanya apabila **Subjek Pemohon** adalah **Dosen** atau **Unit Kelembagaan** dalam jurusannya.
  - Selaraskan dropdown filter **Jenis Dokumen** pada layar **Antrean Dokumen**, seluruh hitungan metrik dashboard antrean, serta daftar dokumen tertua agar menggunakan predikat ketat yang sama.
  - Perketat penjaga otorisasi akses dokumen **Staff TU** pada endpoint pratinjau dan unduh berkas: apabila status dokumen masih termasuk status antrean (`submitted`, `checking_staff`, `revision_needed`), wajib menegakkan isolasi antrean ketat (menolak lintas lingkup dengan `403`, kecuali pembuat dokumen sendiri bila relevan); apabila status dokumen termasuk status **Buku Besar Arsip** (`waiting_signature`, `signed`, `rejected`, `withdrawn`) atau terkait **Tiket Permintaan Dosen**, pertahankan cakupan lintas prodi dalam jurusan induk sesuai **ADR-0013**.
  - Seluruh endpoint detail antrean, API detail antrean, dan mutasi aksi (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`, `Unggah Perbaikan`) tetap menegakkan isolasi antrean ketat dan mengembalikan `403` saat diakses di luar lingkup.
  - Pertahankan aturan cakupan **Buku Besar Arsip**, **Tiket Permintaan Dosen**, dan **Pengajuan Atas Nama** / pengajuan massal sebagaimana ditetapkan dalam **ADR-0013**.

- **Pemindahan Kriteria Kelayakan Berkas Awal ke Modal Teruskan & Pembebasan Ubah Alur**:
  - Hapus kartu inline **Kriteria Kelayakan Berkas Awal** dari halaman detail pemeriksaan **Staff TU** dan pindahkan komponen 3 kotak centang kriteria, lencana penghitung (`0/3` hingga `3/3`), serta kolom catatan pemeriksa opsional ke dalam modal konfirmasi **Teruskan**.
  - Jadikan tombol utama **Teruskan ke {Pejabat Berikutnya}** pada bilah keputusan halaman detail selalu aktif; tombol submit **Teruskan** di dalam modal konfirmasi tetap nonaktif hingga ketiga kotak centang dicentang (dan reset kondisi centang setiap kali modal dibuka untuk dokumen atau sesi konfirmasi baru agar verifikasi selalu sadar dan eksplisit).
  - Pada kontrak endpoint **Teruskan** di controller aksi **Staff TU**, terima dan validasi parameter konfirmasi kelayakan berkas awal (wajib seluruh 3 kriteria terpenuhi) sebelum meneruskan ke layanan alur kerja dokumen, lalu catat ringkasan konfirmasi kelayakan dan catatan pemeriksa ke **Log Audit**.
  - Ubah tombol **Ubah Alur** pada kartu *Alur dokumen* agar langsung membuka modal **Ubah Alur** tanpa melewati pengecekan checklist. Pertahankan tautan pintas **Ubah alur** di dalam modal **Teruskan**.
  - Ubah alur pasca-simpan pada modal **Ubah Alur** agar setelah penyimpanan sukses cukup memperbarui tampilan *timeline*, label tombol **Teruskan**, dan status antarmuka lalu menutup modal **Ubah Alur** tanpa otomatis membuka modal **Teruskan**.
  - Hapus ketergantungan pembacaan kotak centang inline pada pembukaan modal **Tolak/Revisi** sehingga formulir alasan revisi/penolakan berdiri mandiri dan bebas galat klien.

- **Pratinjau & Unduh Dokumen Terkini (Tanda Tangan Parsial) di Halaman Detail**:
  - Definisikan indikator kondisi tanda tangan parsial pada lapisan model/controller detail dokumen: dokumen belum berstatus final (`signed`), namun sudah memiliki minimal satu **Tanda Tangan Digital** yang tersimpan dan berkas aktif dokumen (`file_path`) berbeda dari versi draf terakhir pada tabel **Versi Berkas**.
  - Pada halaman detail **Dosen**, **Mahasiswa**, dan antrean **Staff TU**, ubah sumber pratinjau `iframe` dan tautan unduh bawaan agar memuat berkas aktif dokumen (tanpa memaksa parameter `?v=` atau `version=`) ketika kondisi default, sehingga PDF bertanda tangan parsial langsung tampil dan dapat diunduh secara konsisten lintas peran.
  - Pertahankan dukungan parameter versi eksplisit (`?v=N` / `version=N`) untuk menginspeksi atau mengunduh versi historis dari tabel **Versi Berkas**.
  - Pada kontrol dropdown **Versi Berkas** di ketiga halaman detail tersebut: ketika dokumen sedang bertanda tangan parsial, tampilkan dropdown (meskipun hanya ada 1 versi draf) dengan opsi pertama terpilih otomatis berlabel **`Dokumen Terkini (Tanda Tangan Parsial)`** (memuat endpoint tanpa parameter versi), diikuti daftar versi draf historis (`Versi 1`, `Versi 2`, dst.).
  - Tidak menambahkan baris baru pada tabel **Versi Berkas** saat penandatanganan parsial berlangsung; baris final tetap hanya dibuat saat pengesahan akhir.

- **Penyatuan Antarmuka Notifikasi Dosen**:
  - Hapus aktivasi laci notifikasi khusus pada layout portal **Dosen** beserta templat komponen laci, berkas gaya, dan berkas skrip khususnya, serta hapus percabangan kondisional khusus **Dosen** pada komponen topbar.
  - Seluruh 4 peran (**Mahasiswa**, **Dosen**, **Staff TU**, dan **Master Admin**) menggunakan komponen dropdown lonceng topbar dan pengendali JavaScript notifikasi bersama yang memanggil endpoint API **Notifikasi** bersama (`/api/notifications`, tandai dibaca per item, dan tandai semua dibaca) dengan navigasi berdasarkan `target_url` dari respons API.
  - Verifikasi resolusi `target_url` untuk peran **Dosen** pada controller API **Notifikasi** agar mencakup tautan tujuan aksi dokumen maupun tautan pengaturan PIN (untuk notifikasi reset PIN).

- **Reset PIN Kredensial Penandatanganan oleh Master Admin (ADR-0019)**:
  - Tambahkan metode pengosongan PIN (`clearPin` / `resetPin`) pada model **Kredensial Penandatanganan** yang menyetel `pin_hash = NULL` dan memperbarui `updated_at` tanpa mengubah kolom `signature_image`.
  - Tambahkan endpoint `POST` terproteksi (`auth`, `role:master_admin`, CSRF) pada controller manajemen pengguna **Master Admin** untuk mereset PIN akun **Mahasiswa** dan **Dosen**. Endpoint memvalidasi bahwa pengguna target ada, berstatus peran `mahasiswa` atau `dosen`, serta memiliki `pin_hash` aktif; jika tidak, kembalikan respons galat yang sesuai.
  - Setiap eksekusi **Reset PIN** yang berhasil wajib: (1) mengosongkan `pin_hash`, (2) menulis entri **Log Audit** beraksi `master_admin.user_pin_reset` dengan deskripsi target pengguna, dan (3) membuat **Notifikasi** in-app untuk pengguna bersangkutan agar segera mengatur ulang PIN baru di halaman pengaturan PIN.
  - Pada halaman manajemen pengguna **Mahasiswa** dan **Dosen** di portal **Master Admin**, sertakan informasi status `has_pin` pada kueri daftar pengguna, tambahkan tombol aksi **Reset PIN** pada setiap baris (aktif jika `has_pin = true`, nonaktif dengan keterangan *"PIN belum diatur"* jika `has_pin = false`), serta tambahkan modal konfirmasi **Reset PIN** (sejajar dengan pola modal Reset Password).
  - Pada halaman pengaturan PIN **Dosen**, hapus kartu/tombol tiruan *"Atur Ulang Lewat Email"* beserta handler `alert()` palsunya. Pada kedua halaman pengaturan PIN (**Dosen** dan **Mahasiswa**), tampilkan kotak informasi panduan konsisten saat pengguna sudah memiliki PIN: *"Lupa PIN? Hubungi Master Admin untuk melakukan reset PIN Anda."*

## Testing Decisions

- **Prinsip Pengujian yang Baik**:
  - Pengujian wajib memverifikasi **perilaku eksternal yang dapat diamati** pada batas modul tertinggi (respons otorisasi controller/endpoint, hasil kueri antrean & filter model, mutasi status/basis data, entri **Log Audit**, **Notifikasi**, serta keluaran HTML/kontrak antarmuka yang dirender), bukan detail implementasi internal atau nama helper privat.
  - Pilih *seam* pengujian yang paling sedikit dan setinggi mungkin dengan memanfaatkan langsung pola pengujian unit & integrasi PHP yang sudah mapan di repositori (isolasi transaksi basis data PostgreSQL nyata + render view / eksekusi controller & model).

- **Seam & Modul yang Akan Diuji**:
  1. **Seam Staff TU Keuangan (`Admin Keuangan`) — Seeder, Slot Master Admin, & Batasan Akses**:
     - Uji keberadaan dan integritas akun seeder **Staff TU Keuangan** pada **Unit Akademik** Jurusan TIK (baik pada *seed* lengkap maupun *seed* master) serta aturan slot maksimal 1 `Admin Keuangan` per jurusan pada modul manajemen pengguna **Master Admin**.
     - Uji batas akses operasional **Staff TU Keuangan**: menu **Jenis Dokumen** tersembunyi di sidebar dan seluruh endpoint pengelolaan master **Jenis Dokumen** ditolak (`403`), sedangkan **Staff TU Jurusan** non-Keuangan tetap memiliki akses; sekaligus pastikan **Staff TU Keuangan** di JTIK dapat mengakses antrean berlingkup `jurusan` di JTIK dan ditolak (`403`) pada antrean `prodi` atau jurusan lain.
     - Uji konsistensi penentuan kategori layanan terpusat tanpa residu *hardcoded* peran fiktif pada tampilan alur pengajuan **Mahasiswa** dan **Dosen**.
  2. **Seam Otorisasi & Kueri Isolasi Antrean Staff TU (Jurusan vs Program Studi)**:
     - Uji daftar antrean, metrik dashboard, filter **Jenis Dokumen** antrean, akses detail, pratinjau, unduh, dan aksi mutasi (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`, `Unggah Perbaikan`) untuk **Staff TU Jurusan** dan **Staff TU Program Studi** — memastikan penolakan (`403`) lintas lingkup saat berstatus antrean, pemetaan tunggal **Pengalihan ke Staff TU** berdasarkan jenis **Subjek Pemohon**, serta tidak ada regresi pada **Buku Besar Arsip**, **Tiket Permintaan Dosen**, dan **Pengajuan Atas Nama**.
  3. **Seam Alur Verifikasi Staff TU (Kriteria Kelayakan di Modal Teruskan & Ubah Alur)**:
     - Uji tampilan halaman detail verifikasi **Staff TU** dan modal **Teruskan** (tidak ada kartu checklist inline, tombol utama **Teruskan** aktif, 3 kotak centang + catatan pemeriksa berada di modal **Teruskan**, tombol **Ubah Alur** bebas syarat checklist, modal **Tolak/Revisi** tanpa dependensi checklist).
     - Uji endpoint **Teruskan** di sisi server: menolak permintaan tanpa konfirmasi 3 kriteria kelayakan lengkap, menerima permintaan lengkap, dan mencatat konfirmasi pada **Log Audit**.
  4. **Seam Pratinjau & Unduh Dokumen Tanda Tangan Parsial**:
     - Uji skenario dokumen 2 penandatangan setelah Penandatangan #1 menandatangani: verifikasi endpoint pratinjau & unduh bawaan (tanpa `?v=`) pada portal **Dosen**, **Mahasiswa**, dan **Staff TU** menyajikan berkas bertanda tangan parsial, permintaan `?v=1` tetap menyajikan draf awal, tabel **Versi Berkas** tidak bertambah baris parsial, dan tampilan halaman detail merender opsi bawaan `Dokumen Terkini (Tanda Tangan Parsial)` pada pemilih versi.
  5. **Seam Penyatuan UI Notifikasi Dosen**:
     - Uji rendering layout portal **Dosen** bersama komponen topbar: memastikan komponen dropdown lonceng terpadu digunakan (identik dengan **Mahasiswa**/**Staff TU**/**Master Admin**) dan tidak ada lagi markup/aset laci notifikasi khusus **Dosen**, serta verifikasi resolusi `target_url` pada API **Notifikasi** untuk **Dosen**.
  6. **Seam Reset PIN Master Admin & Panduan Lupa PIN**:
     - Uji endpoint **Reset PIN** pada controller **Master Admin**: sukses mengosongkan `pin_hash` menjadi `NULL` sambil mempertahankan `signature_image`, menulis **Log Audit** `master_admin.user_pin_reset`, mengirim **Notifikasi** ke **Mahasiswa**/**Dosen**, serta menolak target `staff_tu`/`master_admin` atau pengguna tanpa PIN.
     - Uji kelanjutan alur pada controller pengaturan PIN **Mahasiswa** & **Dosen** pasca-reset: pengguna dapat langsung menyimpan PIN baru tanpa `old_pin`.
     - Uji tampilan manajemen pengguna **Master Admin** (status aktif/nonaktif tombol **Reset PIN**) dan tampilan pengaturan PIN **Dosen**/**Mahasiswa** (tidak ada lagi tombol/alert reset lewat email palsu, dan panduan hubungi **Master Admin** tampil).

- **Prior Art Pengujian di Codebase**:
  - Mengikuti pola pengujian yang sudah ada pada rangkaian uji isolasi unit & otorisasi Staff TU (seperti uji isolasi lintas menu Staff TU, uji otorisasi pratinjau dokumen Staff TU, dan uji filter antrean/arsip Staff TU), uji checklist & modal verifikasi antrean Staff TU, uji penandatanganan multi-penandatangan, uji topbar/sidebar, serta uji manajemen pengguna Master Admin & kredensial tanda tangan. Pengujian lama yang secara eksplisit mengharapkan **Staff TU Jurusan** bisa melihat/memproses antrean `prodi` atau mengharapkan kartu checklist inline perlu diperbarui agar selaras dengan **ADR-0018** dan spesifikasi ini.

## Out of Scope

- Penambahan nilai `review_scope = 'keuangan'` atau pembuatan master **Jenis Dokumen** khusus keuangan (diputuskan tetap menggunakan 4 nilai **Lingkup Pemeriksaan** sesuai **ADR-0018**).
- Penambahan akun seeder **Staff TU Keuangan** untuk 6 jurusan lain di luar Jurusan TIK.
- Perubahan cakupan **Buku Besar Arsip**, **Tiket Permintaan Dosen**, dan **Pengajuan Atas Nama** / pengajuan massal yang tetap mengikuti **ADR-0013**.
- Integrasi layanan pengiriman email keluar (*outbound SMTP / OTP*) untuk pemulihan PIN maupun notifikasi email.
- Perubahan fitur reset PIN untuk peran **Staff TU** atau **Master Admin** (karena kedua peran tersebut tidak memiliki **Kredensial Penandatanganan**).
- Penambahan baris baru pada tabel **Versi Berkas** untuk setiap langkah tanda tangan parsial.

## Further Notes

- Keputusan arsitektural terkait isolasi antrean ketat **Staff TU** dan status **Staff TU Keuangan** telah dibakukan pada **ADR-0018** (memperbarui sebagian **ADR-0010** dan **ADR-0013**).
- Keputusan arsitektural terkait mekanisme **Reset PIN** oleh **Master Admin** telah dibakukan pada **ADR-0019**.
- Istilah **Staff TU**, **Staff TU Jurusan**, **Staff TU Keuangan**, dan **Staff TU Program Studi** telah diselaraskan pada `GLOSSARY.md`.
- Sebelum masuk ke tahap implementasi kode atau pemecahan tiket, mohon konfirmasi apakah *seam* pengujian pada bagian **Testing Decisions** di atas sudah sesuai dengan ekspektasi Anda.
