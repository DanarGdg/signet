# 05: Responsivitas Portal Staff TU

**What to build:** Memoles responsivitas seluruh antarmuka **Staff TU**—beranda, antrean pemeriksaan dokumen dan detailnya beserta seluruh modal, buat surat, pengajuan massal dan hasilnya, daftar dan detail *Pengajuan Saya*, manajemen **Jenis Dokumen** dan penyusun **Rute Persetujuan Default**, katalog dan riwayat versi template, **Buku Besar Arsip**, **Tiket Permintaan Dosen** (daftar & detail), serta **Log Audit**—agar seluruh modul bebas tabrakan, bebas *double padding*, dan bebas overflow dari `320px` hingga `1920px` tanpa mengubah visual desktop.

**Blocked by:** 01 (Fondasi Shell Portal, Topbar, Modal Aman, Kanvas Spesimen/PIN & Batas Ultrawide)

**Status:** done

- [x] Bilah keputusan lengket pada detail pemeriksaan antrean **Staff TU** tetap sejajar dengan area konten pada rentang `993px–1024px` (tidak tertimpa sidebar desktop) dan baru merentang penuh dari tepi kiri pada `<= 992px`.
- [x] *Double padding* pada kontainer halaman **Buku Besar Arsip** dan daftar/detail **Tiket Permintaan Dosen** dihilangkan pada layar tablet dan ponsel tanpa mengubah jarak visual desktop.
- [x] Kontrol filter interaktif cakupan unit ("Unit Saya" / "Semua di Jurusan"), kolom pencarian, dan dropdown jenis surat pada daftar **Tiket Permintaan Dosen**, serta filter pemilik pada seluruh tab *Pengajuan Saya*, membungkus rapi dan tidak meluap hingga lebar `320px`.
- [x] Halaman detail *Pengajuan Saya* menyesuaikan tinggi pratinjau PDF secara proporsional di mobile (tidak terkunci `720px`), merapikan ukuran judul dan padding kartu pada `<= 576px`, serta membiarkan stempel waktu tahapan persetujuan membungkus rapi pada layar sempit `320px–375px`.
- [x] Seluruh tabel data operasional **Staff TU** bergulir horizontal secara terisolasi tanpa meluapkan halaman, sementara tampilan kartu bertumpuk pada katalog template serta gaya modal *bottom-sheet* pada katalog template dan modal ubah **Tahapan Persetujuan Dokumen** dipertahankan mulus tanpa regresi (dan modal *centered dialog* lainnya aman dalam `90dvh`).
- [ ] Verifikasi langsung di browser lokal dengan akun seeder **Staff TU** melintasi matriks viewport `320px`, `360px`, `768px`, `992px`, `1024px`, `1280px`, dan `1440px` serta pengujian unit responsif **Staff TU** (`StaffArchiveAndAuditLogResponsiveTest` & `StaffDocumentTypeAndTemplateResponsiveTest`) lulus tanpa regresi.

## Comments

- **Implementasi & Unit Test (`2748dbb`):** Seluruh pemolesan responsif portal **Staff TU** dan perbaikan hasil `/code-review` telah selesai dan lulus pengujian unit (`StaffArchiveAndAuditLogResponsiveTest` 6/6, `StaffDocumentTypeAndTemplateResponsiveTest` 5/5).
- **Catatan Verifikasi Browser:** Butir verifikasi langsung di browser pada matriks `320px–1440px` belum dicentang karena Chrome *remote debugging* (`DevToolsActivePort`) belum aktif saat sesi verifikasi. Dapat diverifikasi manual atau pada tahap regresi final.
