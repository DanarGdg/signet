# 01: Eliminasi Lag Modal Ubah Alur & Isolasi Iframe Pratinjau

**What to build:**
Modal "Ubah alur dokumen" dapat dibuka, ditutup, dan digeser langkah-langkahnya secara mulus pada 60 FPS tanpa beban GPU atau lag stuttering. Perbaikan dicapai dengan mengganti efek `backdrop-filter: blur(3px)` pada backdrop modal dengan warna latar pekat semi-transparan berkinerja tinggi, mengisolasi event pointer pada kontainer iframe pratinjau berkas selama modal terbuka, serta meniadakan animasi skala berat yang memicu repainting berulang.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Aturan CSS `.staff-modal-backdrop` tidak lagi menggunakan properti `backdrop-filter: blur(3px)` dan menggunakan latar `background: rgba(15, 23, 42, 0.65)`.
- [x] Kontainer iframe pratinjau dokumen menerima `pointer-events: none` saat modal aktif (`.modal-open`) sehingga tidak membebani compositor peramban.
- [x] Modal dapat dibuka dari tombol "Ubah Alur" maupun bilah keputusan bawah secara instan tanpa lag atau drop frame.
- [x] Interaksi tombol pindah langkah ke atas, ke bawah, dan tambah langkah terasa responsif tanpa jeda render.
