# 11: Revisi Code Review — Kontrak Hash Tanda Tangan Digital, Base URL CLI, Fallback Unit, dan Dekomposisi Stamping (Ticket #05)

**What to build:** Memperbaiki regresi pengujian E2E akibat penimpaan `signature_hash` setelah insert pada **Tanda Tangan Digital**, menghapus fallback **Unit Akademik** statis, memastikan URL QR menggunakan base URL terkonfigurasi saat dijalankan via CLI, dan merapikan desain layanan stamping PDF. **Delegasi revisi untuk agent pengerja Ticket #05.**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Alur **Tanda Tangan Digital** final tidak lagi memutus kontrak hash pada pengujian E2E `JtikTemplateVisibilityAndWorkflowE2ETest` (menghitung dan menyimpan hash SHA-256 berkas PDF final secara konsisten dan selaras dengan ekspektasi pemanggil/unit test sehingga seluruh suite `JtikTemplateVisibilityAndWorkflowE2ETest` kembali lulus).
- [x] Finalisasi **Tanda Tangan Digital** mewajibkan **Unit Akademik** penerbit tersedia dari dokumen/pemohon dan melempar galat eksplisit bila kosong, tanpa fallback ID unit statis `2`.
- [x] Konfigurasi base URL aplikasi menyediakan canonical URL dari konfigurasi/environment sehingga URL **Verifikasi Dokumen** pada QR code hasil stamping CLI tidak mengarah ke `localhost` secara hardcoded.
- [x] Tanggung jawab pemindaian penanda dan stamping PDF final dipisahkan dari layanan state machine transaksi dokumen ke layanan stamping terdedikasi, dan daftar parameter pemanggil stamping PDF disederhanakan menggunakan objek/array opsi yang ringkas.
