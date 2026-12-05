# 06: Popover Filter Tanggal Interaktif pada Buku Besar Arsip

**What to build:** Elemen **Tanggal** pada **Buku Besar Arsip** (*Arsip Surat*) diubah dari tampilan statis menjadi dropdown popover interaktif berisi preset cepat dan pemilih rentang tanggal kustom yang memfilter tabel serta keempat tab status berdasarkan tanggal efektif dokumen, menjaga perilaku kartu statistik per **Tahun**, mengalihkan **Tahun** otomatis ke *Semua* bila rentang kustom lintas/di luar tahun aktif, dan meneruskan parameter filter ke tautan tab maupun paginasi.

**Blocked by:** 05: Isolasi Unit Akademik, Filter Prodi & Jenis Dokumen Dinamis, dan Proteksi Drawer pada Buku Besar Arsip

**Status:** ready-for-agent

- [x] Klik pada kontrol **Tanggal** di **Buku Besar Arsip** membuka popover berisi preset cepat (*Semua*, *Hari ini*, *7 hari terakhir*, *30 hari terakhir*, *Bulan ini*) dan input rentang tanggal kustom (*Dari* dan *Sampai*) beserta tombol *Terapkan* dan *Reset*, serta label pemicu mencerminkan filter aktif secara ringkas.
- [x] Filter tanggal membandingkan berdasarkan tanggal efektif dokumen (`COALESCE(finalized_at, allocated_at, updated_at, submitted_at)`) sehingga dokumen berstatus *Selesai*, *Menunggu TTD*, maupun *Dibatalkan* tersaring secara akurat.
- [x] Tabel arsip dan angka badge pada keempat tab (*Semua*, *Menunggu TTD*, *Selesai*, *Dibatalkan*) berubah mengikuti filter tanggal aktif, sedangkan 4 kartu statistik atas tetap menampilkan ringkasan per **Tahun** aktif (dalam cakupan unit Staff TU).
- [x] Memilih rentang tanggal kustom yang melintasi lebih dari satu tahun atau berada di luar **Tahun** yang sedang aktif secara otomatis mengubah filter **Tahun** menjadi *Semua* agar hasil tidak kosong mendadak.
- [x] Parameter filter tanggal (`date_preset`, `date_from`, `date_to`) tetap terbawa pada seluruh tautan perpindahan tab status dan tombol paginasi, serta tetap menjaga kompatibilitas mundur bagi panggilan model/view eksisting.
- [x] Pengujian otomatis melalui eksekusi controller terhadap PostgreSQL nyata dan pemeriksaan DOM memverifikasi seluruh preset, rentang kustom, auto-switch tahun, dan propagasi query URL.
