---
status: accepted
---

# Isolasi Ketat Antrean Staff TU per Lingkup Pemeriksaan dan Status Staff TU Keuangan

Memperketat isolasi antrean verifikasi dan seluruh interaksi aksinya agar **Staff TU Jurusan** (termasuk **Staff TU Keuangan**) hanya melihat serta memproses berkas berlingkup `jurusan` dan **Staff TU Program Studi** hanya melihat serta memproses berkas berlingkup `prodi` miliknya, sambil mempertahankan cakupan lintas program studi pada **Buku Besar Arsip**, **Tiket Permintaan Dosen**, dan pengajuan atas nama per [ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md). Keputusan ini memperbarui sebagian Keputusan #2 pada [ADR-0010](0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md) dan Keputusan #1 bagian Antrean Dokumen pada [ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md).

## Context

Sebelumnya, [ADR-0010](0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md) memberikan wewenang kepada **Staff TU Jurusan** untuk melihat dan memproses antrean dokumen berlingkup `prodi` dari seluruh program studi di bawah jurusannya. Dalam praktik operasional, keterbukaan lintas tingkat pada antrean ini mencampur tanggung jawab pemeriksaan berkas antara tingkat jurusan dan tingkat program studi, membuat antrean jurusan penuh dengan pengajuan prodi, serta membuka celah interaksi aksi, pratinjau, maupun unduhan berkas antrean di luar unit penangan semestinya. Selain itu, dokumen hasil **Pengalihan ke Staff TU** ([ADR-0014](0014-pengalihan-dokumen-langsung-dosen-ke-staff-tu.md)) sebelumnya muncul ganda di antrean prodi sekaligus jurusan.

Pada saat yang sama, keberadaan **Staff TU Keuangan** (`Admin Keuangan`) di **Unit Akademik** JTIK belum terdokumentasi di `GLOSSARY.md` maupun ADR sehingga sempat menimbulkan keraguan apakah ia merupakan peran fiktif yang di-hardcode atau kategori layanan resmi **Staff TU**.

## Decision

1. **Isolasi Ketat Antrean Dokumen dan Seluruh Aksi Pemeriksaan**:
   - **Staff TU Jurusan** (dan **Staff TU Keuangan**) hanya dapat melihat antrean, metrik dashboard antrean, opsi filter **Jenis Dokumen** antrean, detail pemeriksaan, pratinjau, unduh berkas antrean, serta menjalankan seluruh aksi (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`, `Unggah Perbaikan`) untuk dokumen berlingkup `jurusan` (`review_scope = 'jurusan'`) dalam cakupan jurusannya. Akses ke dokumen berlingkup `prodi` yang masih berada dalam status antrean (`submitted`, `checking_staff`, `revision_needed`) ditolak (`403`).
   - **Staff TU Program Studi** hanya dapat melihat dan memproses dokumen berlingkup `prodi` (`review_scope = 'prodi'`) yang subjek pemohonnya berada pada program studi miliknya sendiri. Akses ke dokumen berlingkup `jurusan` atau milik prodi lain dalam status antrean ditolak (`403`).
2. **Pemetaan Tunggal untuk Pengalihan ke Staff TU ([ADR-0014](0014-pengalihan-dokumen-langsung-dosen-ke-staff-tu.md))**:
   - Dokumen yang berasal dari **Pengajuan Langsung ke Dosen** (`review_scope = 'dosen'`) lalu dialihkan ke jalur resmi (`route_type = 'pejabat'`) tidak lagi muncul ganda di dua tingkat antrean:
     - Jika **Subjek Pemohon** adalah **Mahasiswa**, berkas masuk secara eksklusif ke antrean **Staff TU Program Studi** asal mahasiswa tersebut.
     - Jika **Subjek Pemohon** adalah **Dosen** atau **Unit Kelembagaan**, berkas masuk secara eksklusif ke antrean **Staff TU Jurusan** jurusan induk terkait.
3. **Pelestarian Cakupan Lintas Prodi di Luar Antrean ([ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md))**:
   - **Buku Besar Arsip** (untuk status `waiting_signature`, `signed`, `rejected`, `withdrawn`, termasuk pratinjau dan unduh arsipnya), **Tiket Permintaan Dosen**, serta **Pengajuan Atas Nama** / pengajuan massal (yang langsung meluncur ke pejabat tanpa masuk antrean TU) **tetap** mempertahankan cakupan yang ditetapkan pada [ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md).
4. **Status Resmi dan Cakupan Staff TU Keuangan (`Admin Keuangan`)**:
   - **Staff TU Keuangan** diakui sebagai kategori layanan operasional resmi **Staff TU** (`role = 'staff_tu'`, kategori layanan `Admin Keuangan`) pada tingkat **Unit Akademik** jurusan (dengan data seeder pada Jurusan TIK/JTIK), bukan peran otentikasi terpisah maupun percabangan *hardcoded* pada alur pengajuan mahasiswa/dosen.
   - **Lingkup Pemeriksaan** tetap mempertahankan 4 nilai (`prodi`, `jurusan`, `none`, `dosen`) tanpa menambah `review_scope = 'keuangan'`. **Staff TU Keuangan** berbagi antrean berlingkup `jurusan` bersama **Staff TU Jurusan** di jurusannya, tetapi tetap tidak memiliki kewenangan atas pengelolaan master **Jenis Dokumen**.

## Considered Options

- **Memperketat juga Buku Besar Arsip, Tiket Permintaan Dosen, dan Pengajuan Atas Nama menjadi eksklusif per lingkup**: Ditolak karena memutus pengawasan arsip tingkat jurusan atas surat resmi program studi dan menghambat layanan pembuatan surat **Dosen** lintas program studi dalam satu jurusan yang sudah ditetapkan pada [ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md).
- **Menambahkan `review_scope = 'keuangan'` dan jenis dokumen khusus keuangan**: Ditolak pada tahap ini untuk menjaga kesederhanaan skema **Lingkup Pemeriksaan** dan master **Jenis Dokumen**, sambil tetap mengakui **Staff TU Keuangan** secara resmi di data master dan dokumentasi domain.

## Consequences

- **Positif**:
  - Pemisahan beban kerja dan tanggung jawab pemeriksaan berkas antara **Staff TU Program Studi** dan **Staff TU Jurusan** menjadi tegas di seluruh endpoint antrean, detail, pratinjau, unduh, dan mutasi aksi.
  - Tidak ada lagi dokumen hasil **Pengalihan ke Staff TU** yang tampil ganda dan berisiko diproses bersamaan oleh dua tingkat TU.
  - Pengawasan arsip jurusan dan layanan surat **Dosen** lintas prodi tetap berjalan mulus tanpa regresi.
- **Konsekuensi / Mitigasi**:
  - Endpoint pratinjau dan unduh berkas bagi **Staff TU** wajib membedakan status dokumen: menegakkan isolasi antrean ketat saat dokumen berstatus antrean (`submitted`, `checking_staff`, `revision_needed`), dan mengikuti aturan **Buku Besar Arsip** saat berstatus `waiting_signature`, `signed`, `rejected`, atau `withdrawn`.
  - Pengujian unit/integrasi yang sebelumnya memverifikasi bahwa **Staff TU Jurusan** dapat melihat/memproses antrean `prodi` perlu diperbarui untuk memverifikasi penolakan (`403`) dan pemisahan antrean yang baru.
