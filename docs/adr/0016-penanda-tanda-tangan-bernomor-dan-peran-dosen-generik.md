---
status: accepted
---

# Penanda Tanda Tangan Bernomor, Pemetaan Slot Eksplisit, dan Peran Fungsional Dosen Generik

> **Pembaruan (ADR-0021):** **Pengajuan Bebas Template** (`Lainnya`) tidak lagi masuk kategori jalur penandatangan tunggal `{{ttd}}`, melainkan dialihkan ke jalur persetujuan resmi melalui **Staff TU** (`SYS-LAINNYA`) sehingga mengikuti standar penanda bernomor `{{ttd_1}}`, `{{ttd_2}}`, dst. sesuai [ADR-0021](./0021-pengajuan-bebas-template-berbasis-usulan-alur-dan-pemeriksaan-staff-tu.md).

Menetapkan standar *cutover* **Penanda Sistem** tanda tangan menjadi `{{ttd_1}}`, `{{ttd_2}}`, dst. pada jalur persetujuan resmi bertahap dan `{{ttd}}` pada jalur penandatangan tunggal (**Tanda Tangan Mandiri** serta **Pengajuan Langsung ke Dosen** / **Pengajuan Bebas Template**), menyimpan pemetaan slot penanda secara eksplisit pada setiap langkah **Penandatangan** (`signature_marker`), menerapkan validasi kecocokan 1-ke-1, serta menyederhanakan peran fungsional di **Rute Persetujuan Default** dan **Ubah Alur** menjadi `Dosen` generik dalam lingkup jurusan induk.

## Context

Sebelumnya, penempatan tanda tangan pada alur persetujuan resmi memetakan nama jabatan pada langkah persetujuan secara dinamis ke token berbasis jabatan (`{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{ttd_dosen}}`, dst.). Pendekatan ini menimbulkan tiga hambatan operasional:

1. **Ketergantungan ketat pada nama jabatan**: Ketika **Staff TU** mengganti pejabat struktural dengan **Dosen** non-struktural atau pejabat lain melalui **Ubah Alur**, penanda yang dicari sistem tidak lagi cocok dengan penanda yang tertulis di berkas PDF sehingga proses pratinjau dan penandatanganan gagal (`422`).
2. **Bentrok penanda untuk multi-penandatangan Dosen**: Semua langkah fungsional `Dosen` sebelumnya dipetakan ke satu token yang sama (`{{ttd_dosen}}`), sehingga satu dokumen tidak dapat ditandatangani oleh lebih dari satu **Dosen** secara terpisah. Di sisi lain, dropdown **Ubah Alur** sebelumnya hanya menyediakan satu opsi fungsional *hardcoded* (`Dosen Pembimbing`), dan validasi jabatan ganda pada **Rute Persetujuan Default** memblokir penambahan lebih dari satu langkah `Dosen`.
3. **Fragmentasi penanda jalur tunggal**: **Tanda Tangan Mandiri** (ADR-0015) menggunakan `{{ttd_saya}}` sedangkan **Pengajuan Langsung ke Dosen** (ADR-0013) menggunakan `{{ttd_dosen}}`, padahal keduanya sama-sama jalur satu penandatangan. Selain itu, template `ACC-TA` sebelumnya mencantumkan `{{ttd_saya}}` dan `{{ttd_dosen}}` bersamaan, serta dokumen hasil **Pengalihan ke Staff TU** (ADR-0014) membawa penanda `{{ttd_dosen}}` yang tidak cocok dengan penanda pejabat.

## Decision

1. **Standar Cutover Penanda Sistem Tanda Tangan**:
   - **Jalur persetujuan resmi bertahap** (**Jenis Dokumen**, **Rute Persetujuan Default**, **Tahapan Persetujuan Dokumen**, termasuk pengajuan oleh **Staff TU** dan pengajuan massal): seluruh template dan validasi dibakukan ke **`{{ttd_1}}`, `{{ttd_2}}`, dst.** Penomoran hanya menghitung langkah bertipe tanda tangan (**Penandatangan**); langkah pemeriksaan **Staff TU** dan **Verifikator** (ACC) tidak memiliki penanda tanda tangan.
   - **Jalur penandatangan tunggal** (**Tanda Tangan Mandiri** serta **Pengajuan Langsung ke Dosen** / **Pengajuan Bebas Template**, termasuk `ACC-TA`): dibakukan ke **`{{ttd}}`**. Ketentuan ini memperbarui token penanda pada **ADR-0013** (`{{ttd_dosen}}` → `{{ttd}}`) dan **ADR-0015** (`{{ttd_saya}}` → `{{ttd}}`), sementara kewajiban penanda tanda tangan, sifat opsional `{{qr_verifikasi}}`, privasi berkas mandiri, dan larangan *fallback* sudut tetap berlaku.
   - **Jembatan Pengalihan ke Staff TU (ADR-0014)**: berkas PDF hasil pengalihan yang memuat `{{ttd}}` tetap diterima sebagai slot tanda tangan yang sah pada **Ubah Alur** apabila dokumen cukup disahkan oleh satu **Penandatangan**, tanpa memaksa **Mahasiswa** merevisi berkas.
2. **Pemetaan Slot Eksplisit (`signature_marker`) pada Setiap Langkah Penandatangan**:
   - Tabel `approval_routes` (**Rute Persetujuan Default**) dan `document_approval_steps` (**Tahapan Persetujuan Dokumen**) menyimpan kolom `signature_marker` (`VARCHAR(50) NULL`) secara eksplisit untuk langkah bertipe tanda tangan.
   - Pada pembuatan/pengeditan **Jenis Dokumen** maupun **Ubah Alur**, sistem mengisi `signature_marker` secara otomatis berurutan (`{{ttd_1}}`, `{{ttd_2}}`, dst.), namun **Staff TU** tetap dapat menukar pasangan slot apabila tata letak ruang tanda tangan di dokumen tidak mengikuti urutan langkah.
   - Pratinjau tanda tangan, penandatanganan satuan, dan penandatanganan massal (*bulk sign*) membaca `signature_marker` langsung dari baris langkah aktif tanpa lagi menebak token dari `role_label`.
   - Halaman detail **Template Dokumen** bagi **Mahasiswa** menampilkan setiap penanda bernomor berdampingan dengan label perannya (misalnya `{{ttd_1}}` `Kaprodi`, `{{ttd_2}}` `Kajur`) agar tetap jelas bagi pengguna.
3. **Validasi Ketat Kecocokan 1-ke-1**:
   - Penyimpanan master **Jenis Dokumen** (berkas `.docx`) maupun penerusan dokumen oleh **Staff TU** setelah **Ubah Alur** wajib memblokir proses apabila:
     a. jumlah **Penandatangan** melebihi slot penanda yang tersedia pada berkas, atau
     b. terdapat slot `{{ttd_*}}` / `{{ttd}}` yatim pada berkas yang tidak terikat ke langkah **Penandatangan** mana pun (sehingga mencegah kebocoran teks penanda mentah tercetak pada surat resmi final; **Staff TU** wajib melakukan **Revisi Dokumen** atau mengunggah berkas perbaikan).
4. **Penyederhanaan Peran Fungsional Menjadi `Dosen` Generik (Lingkup Jurusan)**:
   - Opsi peran fungsional pada **Ubah Alur** dan **Rute Persetujuan Default** (`/staff/document-types/create` & `edit`) disederhanakan menjadi **`Dosen`** saja (menghapus `Dosen Pembimbing` sebagai peran penugasan sistem terpisah di `GLOSSARY.md`).
   - Opsi `Dosen` dapat ditambahkan lebih dari satu kali dalam satu alur (dikecualikan dari larangan jabatan ganda yang tetap berlaku bagi jabatan struktural seperti `Kaprodi`/`Kajur`), dapat berperan sebagai **Verifikator** maupun **Penandatangan**, dan daftar personil yang dapat dipilih **Staff TU** dibatasi pada seluruh **Dosen** aktif dalam **Unit Akademik** jurusan induk (selaras dengan ADR-0010 dan ADR-0013).

## Considered Options

- **Alternatif yang ditolak — Pemetaan implisit murni berdasarkan urutan Penandatangan tanpa kolom `signature_marker`**: Lebih sederhana di skema basis data, tetapi tanda tangan akan tertempel di kotak yang salah apabila **Staff TU** menukar urutan penandatanganan pada berkas PDF yang sudah diunggah, serta gagal menangani berkas ber-`{{ttd}}` hasil **Pengalihan ke Staff TU**.
- **Alternatif yang ditolak — Mempertahankan penanda berbasis jabatan (`{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{ttd_dosen}}`)**: Tidak dapat mendukung multi-penandatangan **Dosen** pada satu dokumen dan selalu patah saat **Staff TU** mengganti pejabat penandatangan melalui **Ubah Alur**.
- **Alternatif yang ditolak — Mempertahankan penanda berbeda `{{ttd_saya}}` dan `{{ttd_dosen}}` di jalur tunggal**: Menambah beban kognitif pengguna untuk menghafal token berbeda pada jalur yang sama-sama hanya membutuhkan satu tanda tangan, dan menyulitkan transisi saat **Pengalihan ke Staff TU**.

## Consequences

- **Positif**:
  - **Staff TU** bebas menyusun alur dengan kombinasi jabatan struktural dan satu atau lebih **Dosen** dalam lingkup jurusan tanpa pernah bentrok penanda.
  - Pratinjau tanda tangan, tanda tangan satuan, dan tanda tangan massal (*bulk sign*) menjadi deterministik karena langsung merujuk pada `signature_marker` per langkah.
  - Kontrak penanda bagi pengguna menjadi sederhana dan konsisten: `{{ttd}}` untuk satu tanda tangan (mandiri / langsung ke dosen) dan `{{ttd_1}}`, `{{ttd_2}}`, dst. untuk surat resmi bertahap.
- **Konsekuensi / Mitigasi Implementasi**:
  - Engine PDF (`bin/scan_markers.js` dan `bin/stamp_pdf.js`) wajib memperbarui filter penanda dari `startsWith('ttd_')` menjadi `(key === 'ttd' || key.startsWith('ttd_'))` agar `{{ttd}}` terdeteksi dan ditempel dengan benar.
  - Seluruh modul penghitung penanda berbasis jabatan—termasuk **Jenis Dokumen**, **Ubah Alur**, **Pengajuan oleh Staff TU** (`StaffSubmission`, `staff-submission.js`), **Pengajuan Massal** (`BatchSubmissionController`), **Tanda Tangan Mandiri**, serta **Pengajuan Langsung ke Dosen**—harus dimigrasikan serentak.
  - Seluruh berkas template fisik di `storage/templates/` (`bin/generate_templates.js`), data *seed*, serta skenario pengujian terkait wajib diperbarui agar selaras dengan skema `signature_marker`, `{{ttd_1}}`/`{{ttd_2}}`/`{{ttd}}`, dan peran `Dosen`.
