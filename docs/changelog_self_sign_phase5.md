# Laporan Perubahan & Dokumentasi Fitur: Tanda Tangan Sendiri (Fase 5) & Pengaturan PIN/TTD (Fase 6)

Dokumen ini merangkum seluruh perubahan, penambahan berkas, implementasi logika, dan aset yang telah selesai dibuat dan diverifikasi sebelum dilakukan `git push` ke repositori.

---

## 1. Ringkasan Fitur yang Diimplementasikan

### 1.1 Tanda Tangan Sendiri (Self-Sign Wizard)
Mengimplementasikan alur lengkap penandatanganan dokumen mandiri oleh mahasiswa secara presisi 1:1 sesuai desain Figma:
- **Dashboard Tanda Tangan Sendiri (`/self-sign`)**:
  - **Unconfigured State (Figma Node `7:1743`)**: Tombol aksi non-aktif, banner peringatan atur tanda tangan & PIN, kartu *Cara kerja* 3 langkah, *empty state* pada *Riwayat Terbaru*, dan kartu *Tanda Tangan Saya* dengan status *Belum diatur*.
  - **Configured State (Figma Node `7:1486`)**: Tombol *Ajukan Dokumen* aktif, tabel *Riwayat Terbaru* dengan pagination (`Menampilkan 4 dari 12 dokumen`) dan tombol aksi *Unduh* + *Verifikasi*, kartu *Tanda Tangan Saya* menampilkan spesimen tanda tangan aktif terverifikasi serta tombol *Ubah Tanda Tangan* dan *Ubah PIN*.
- **Wizard 4 Tahap (`/self-sign/create`)**:
  - **Tahap 1: Unggah PDF (Figma Node `7:1928` & `7:2130`)**: Drag & drop zone berkas PDF (maksimal 10 MB). Ketika berkas dipilih, kartu berganti otomatis menampilkan ikon PDF merah, metadata berkas, jumlah halaman, badge *Berkas sesuai*, badge deteksi penanda `{{ttd_saya}}`, tombol ganti dan hapus berkas, serta tombol *Lanjut ke Posisi*.
  - **Tahap 2: Pilih Posisi (Figma Node `11:2341` & `12:2695`)**: Pratinjau dokumen PDF secara langsung (*live native PDF viewer*) dengan overlay interaktif. Mendukung 2 mode:
    - *Penanda tidak ditemukan*: Pengguna bebas memilih halaman (terakhir, pertama, nomor tertentu) dan posisi (kiri bawah, tengah bawah, kanan bawah).
    - *Penanda ditemukan (Terkunci)*: Pilihan posisi otomatis terkunci mengikuti tag `{{ttd_saya}}`.
  - **Tahap 3: Konfirmasi PIN (Figma Node `15:3070` & `15:3451`)**: Pratinjau dokumen final dengan tombol *Konfirmasi & Tandatangani*. Membuka modal pop-up PIN 6 digit, tautan lupa PIN, kotak centang pernyataan persetujuan hukum, dan tombol eksekusi.
  - **Tahap 4: Selesai (Figma Node `17:3581`)**: Banner sukses hijau, pratinjau dokumen dengan PDF yang telah dibubuhi stempel tanda tangan, detail nomor dokumen pelacakan (`TS/YYYY/xxxx`), tanggal pengesahan, dan tombol aksi: *Unduh Dokumen PDF*, *Salin Tautan Verifikasi*, *Verifikasi Dokumen*, dan *Tandatangani Dokumen Lain*.

### 1.2 Server-Side Stempel PDF Fisik (Backend Stamper)
- Menggunakan integrasi runner Node.js (`pdf-lib`) via `App\Helpers\PdfSigner`.
- Menstempel tanda tangan gambar/spesimen asli, nama penandatangan, NIM/NIP, tanggal pengesahan, dan kode QR validasi PNJ secara permanen ke dalam file biner PDF.
- Hasil stempel otomatis disimpan di direktori `public/storage/uploads/documents/` dan langsung dapat diunduh pada Tahap 4.

### 1.3 Pengaturan Tanda Tangan & Keamanan PIN (Fase 6 Linkage)
- **Pengaturan Tanda Tangan (`/settings/signature`)**: Mendukung gambar langsung menggunakan canvas signature pad interaktif atau unggah berkas gambar tanda tangan, lengkap dengan pratinjau dokumen mini.
- **Keamanan PIN (`/settings/pin`)**: Form pembuatan dan perubahan PIN 6 digit angka terenkripsi (*bcrypt hash*).

---

## 2. Rincian File yang Dibuat & Dimodifikasi

### 2.1 File Baru (Untracked Files)
1. **Controllers & Helpers**:
   - `app/Controllers/SelfSignController.php`: Logika utama dashboard, wizard langkah 1-4, upload dokumen, validasi PIN, dan pembuatan nomor tracking `TS/YYYY/xxxx`.
   - `app/Controllers/SettingsController.php`: Controller halaman pengaturan tanda tangan dan PIN.
   - `app/Helpers/PdfSigner.php`: Helper PHP yang memanggil stamper biner PDF.
   - `bin/stamp_pdf.js`: Script Node.js (`pdf-lib`) untuk menyematkan teks tanda tangan, gambar tanda tangan, garis bawah, dan QR code ke biner PDF secara presisi.
2. **Views & Komponen**:
   - `app/Views/self-sign/index.php`: Tampilan dashboard *Tanda Tangan Sendiri* (mode unconfigured & configured).
   - `app/Views/self-sign/create.php`: Tampilan alur 4 tahap wizard, modal dialog PIN, serta pratinjau PDF interaktif.
   - `app/Views/settings/signature.php`: Tampilan halaman pengaturan tanda tangan.
   - `app/Views/settings/pin.php`: Tampilan halaman pengaturan PIN keamanan.
   - `app/Views/components/pin-input.php`: Komponen reusable input PIN 6 digit dengan auto-tab dan masking.
   - `app/Views/components/signature-pad.php`: Komponen reusable canvas pad untuk menggambar tanda tangan.
3. **Assets Frontend (CSS, JS, Icons, Images)**:
   - `public/css/self-sign.css`: Seluruh stylesheet spesifik alur tanda tangan mandiri dan pengaturan PIN.
   - `public/js/signature-pad.js`: Script interaktif canvas tanda tangan.
   - `public/js/pin-input.js`: Script interaktif navigasi dan validasi digit PIN.
   - `public/js/modal.js`: Script pembuka dan penutup modal dialog.
   - `public/assets/icons/figma_*.svg`: 38+ aset ikon vektor SVG 1:1 diekstrak langsung dari desain Figma.
   - `public/assets/images/figma_qr_pnj.png`: Gambar PNG QR Code resmi PNJ validasi TTE.
4. **Konfigurasi Dependensi**:
   - `package.json` & `package-lock.json`: Dependensi `pdf-lib` untuk stempel PDF.
   - `composer.json` & `composer.lock`: Autoloader vendor pendukung.

### 2.2 File yang Dimodifikasi (Modified Files)
1. `config/routes.php`:
   - Mendaftarkan rute GET & POST `/self-sign`, `/self-sign/create`, `/self-sign/upload`, `/self-sign/sign`, `/settings/signature`, dan `/settings/pin`.
2. `core/Request.php`:
   - Menambahkan pembacaan payload `php://input` JSON pada request POST sehingga API fetch dapat mengirim JSON maupun Form-data secara transparan.
3. `core/Router.php`:
   - Menambahkan getter `getRoutes()` untuk kemudahan pengujian rute.
4. `core/App.php`:
   - Menambahkan pengecekan dan pemuatan otomatis `vendor/autoload.php` jika file ada.
5. `public/index.php`:
   - Menambahkan penanganan static file routing untuk PHP Built-in Server (`php -S`).
6. `app/Views/layouts/app.php`:
   - Memuat file stylesheet `self-sign.css` dan script komponen `signature-pad.js`, `pin-input.js`, serta `modal.js`.

---

## 3. Rekomendasi Konfigurasi `.gitignore` Sebelum Push

Agar repositori Git tetap bersih, folder dependensi dan berkas unggahan pengguna sebaiknya tidak diikutsertakan ke dalam commit:
- `node_modules/`
- `vendor/`
- `public/storage/uploads/documents/signed_*`
- `storage/uploads/signatures/sig_*`

---

## 4. Status Verifikasi Teknis

- [x] **Linting PHP**: Bebas dari syntax error (`php -l` seluruh file sukses).
- [x] **Testing Stamper PDF**: Berhasil memproses stempel pada berkas sampel dan menghasilkan PDF fisik bertanda tangan.
- [x] **Kesesuaian Figma**: Sesuai 1:1 pada seluruh 9 frame target (warna `#0C7D9E`, typography, margin, padding, serta icon aset).
- [x] **Keamanan PIN**: Menggunakan enkripsi hash `password_verify` bcrypt.

