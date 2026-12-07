---
status: accepted
---

# Reset PIN Kredensial Penandatanganan oleh Master Admin

Menetapkan bahwa pemulihan lupa PIN pada **Kredensial Penandatanganan** milik **Mahasiswa** maupun **Dosen** dilakukan oleh **Master Admin** melalui aksi **Reset PIN** yang mengosongkan hash PIN (`pin_hash = NULL`) tanpa mengubah gambar spesimen tanda tangan, disertai pencatatan **Log Audit** dan **Notifikasi** in-app, menggantikan alur pemulihan lewat email yang tidak tersedia di sistem.

## Context

Sesuai [ADR-0005](0005-normalisasi-kredensial-tanda-tangan-dan-verifikasi.md), setiap pembubuhan **Tanda Tangan Digital** maupun **Tanda Tangan Mandiri** mewajibkan verifikasi PIN 6 digit yang disimpan terenkripsi pada `user_signature_credentials`. Namun SIGNET tidak mengintegrasikan layanan pengiriman email keluar (*outbound mail / OTP recovery*), sehingga apabila **Mahasiswa** atau **Dosen** lupa PIN mereka tidak dapat mengubah PIN (karena form ubah PIN mewajibkan PIN lama) maupun memulihkannya secara mandiri. Sebelumnya halaman pengaturan PIN **Dosen** bahkan menampilkan tombol tiruan *"Atur Ulang Lewat Email"* yang hanya memunculkan dialog `alert()` tanpa proses backend.

## Decision

1. **Otoritas Tunggal Reset PIN pada Master Admin**:
   - Hanya **Master Admin** yang berwenang melakukan **Reset PIN** terhadap akun **Mahasiswa** dan **Dosen** melalui halaman manajemen pengguna. Peran **Staff TU** dan **Master Admin** tidak memiliki **Kredensial Penandatanganan** sehingga tidak memiliki aksi ini.
2. **Mekanisme Pengosongan Hash (`pin_hash = NULL`) Tanpa Menghapus Spesimen**:
   - Aksi **Reset PIN** mengosongkan `user_signature_credentials.pin_hash` menjadi `NULL` dengan tetap mempertahankan `signature_image` (spesimen tanda tangan visual).
   - Kondisi `pin_hash = NULL` secara otomatis mengembalikan pengguna ke status *"PIN belum diatur"*, sehingga saat **Mahasiswa** atau **Dosen** membuka pengaturan PIN atau mencoba menandatangani dokumen, sistem mengarahkan mereka untuk membuat PIN 6 digit baru sendiri tanpa memerlukan PIN lama.
3. **Akuntabilitas Audit dan Pemberitahuan Pengguna**:
   - Setiap aksi **Reset PIN** wajib dicatat pada **Log Audit** (`master_admin.user_pin_reset`) dan mengirimkan **Notifikasi** in-app kepada pengguna bersangkutan agar segera mengatur ulang PIN barunya.
4. **Penghapusan UI Pemulihan Email Tiruan**:
   - Tombol tiruan *"Atur Ulang Lewat Email"* dihapus dan halaman pengaturan PIN **Mahasiswa** maupun **Dosen** menampilkan panduan konsisten untuk menghubungi **Master Admin** apabila lupa PIN.

## Considered Options

- **Master Admin menginputkan PIN sementara 6 digit (seperti Reset Password)**: Ditolak karena **Kredensial Penandatanganan** memiliki implikasi hukum keabsahan tanda tangan; membiarkan **Master Admin** mengetahui atau menetapkan nilai PIN pengguna merusak prinsip kerahasiaan kredensial personal dan memperbesar risiko penyalahgunaan tanda tangan.
- **Membangun pemulihan OTP lewat email**: Ditolak karena infrastruktur email transaksional berada di luar cakupan sistem saat ini.

## Consequences

- **Positif**:
  - **Master Admin** tidak pernah mengetahui nilai PIN baru milik **Mahasiswa** atau **Dosen**.
  - Spesimen gambar tanda tangan pengguna tidak hilang saat PIN direset.
  - Memanfaatkan langsung alur pembuatan PIN perdana yang sudah ada tanpa menambah skema tabel baru.
- **Konsekuensi / Mitigasi**:
  - Selama `pin_hash` masih `NULL`, pengguna tidak dapat menandatangani dokumen sampai mengatur PIN baru pada pengaturan **Kredensial Penandatanganan**.
  - Seluruh jejak reset PIN dapat diaudit pada layar **Log Audit** untuk kepatuhan keamanan.
