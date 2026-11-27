# 20: Revisi Ticket 06, 13 & 17 — Penyelarasan Format Hasil runAll pada Uji Banner Kontekstual Tanda Tangan Mandiri

**What to build:** Menyesuaikan format kembalian metode `runAll()` pada `Issue06TandaTanganMandiriContextualBannerTest` agar mengembalikan array asosiatif `[namaMethod => ['passed' => bool, 'error' => ?string]]` sesuai kontrak runner `bin/test-workflow.php`, sehingga setiap kasus uji tercetak dengan nama metode yang jelas dan aman saat terjadi kegagalan.

**Penanggung jawab asal:** Ticket 06 (`06-penyederhanaan-tanda-tangan-mandiri-dan-banner-kontekstual.md`) / Ticket 13 (`13-revisi-ticket-06-uji-tanda-tangan-mandiri-dan-partial-bersama.md`) / Ticket 17 (`17-revisi-lanjutan-ticket-06-13-uji-self-sign-dan-registrasi-suite.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] `Issue06TandaTanganMandiriContextualBannerTest::runAll()` mengembalikan array berkey nama method uji dengan struktur `['passed' => bool, 'error' => ?string]`.
- [x] Runner `bin/test-workflow.php` mencetak label `[PASS] <namaMethod>` untuk ketiga kasus uji banner kontekstual **Tanda Tangan Mandiri** (bukan `[PASS] 0`).
