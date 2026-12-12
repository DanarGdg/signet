# 10: Integrasi Akhir & Verifikasi Regresi Penuh (PostgreSQL + Browser E2E)

**What to build:** Mengintegrasikan hasil seluruh 9 jalur paralel (`01`–`09`), memuat ulang perubahan skema dan objek PL/pgSQL terbaru ke basis data lokal, memastikan seluruh suite pengujian otomatis PHP & *smoke test* HTTP lulus 100%, serta melakukan verifikasi interaktif langsung di browser (`http://localhost:8000`) lintas seluruh peran agar bebas regresi.

**Blocked by:** 01 (Pengajuan Massal — Deteksi Pemohon Fleksibel, Validasi Penuh & Penanda ADR-0016), 02 (Pengajuan Tunggal, Teruskan, FlowBuilder, Beranda & Antrean Staff TU), 03 (Tata Kelola Template & Master Jenis Dokumen Staff TU), 04 (Tiket Permintaan Dosen, Buku Besar Arsip & Log Aktivitas Staff TU), 05 (Keamanan Sesi, Spesimen TTD (PNG/JPG), Privasi Tanda Tangan Mandiri (ADR-0015) & Guard Akses Berkas), 06 (Integritas Core Workflow, Anti-Replay, Penarikan Dokumen, Notifikasi & Verifikasi Publik), 07 (Katalog Template Lintas Peran (`/templates/*`) & Penyempurnaan Portal Mahasiswa), 08 (Portal Dosen — Tindakan ACC/TTD, Riwayat, Beranda & Minta Surat), 09 (Portal Master Admin & Suksesi Jabatan Struktural (PL/pgSQL))

**Status:** done

- [x] Perubahan skema dan objek PL/pgSQL dari jalur paralel (`04` dan `09`) termuat bersih ke basis data PostgreSQL lokal (`signet_db`) tanpa konflik maupun galat.
- [x] Seluruh suite pengujian unit & integrasi PHP, pengujian state machine workflow, pengujian routing Master Admin, tampilan dinamis, dan *smoke test* HTTP lulus 100% tanpa kegagalan.
- [x] Verifikasi langsung di browser (`http://localhost:8000`) memastikan halaman **Pengajuan Massal** (`/staff/batch`) & pratinjau alurnya berjalan tanpa error konsol JS, sementara deteksi otomatis `Nama_NIM.pdf` (`Danar Mahasiswa_4332301001.pdf`), `NIM_Nama.pdf`, dan tombol *"Ubah pemohon"* terverifikasi lulus penuh di suite `Issue01BatchSubmissionAuditFixTest` & `Issue01BatchSubmissionPureLogicTest` *(catatan: unggah file lokal via MCP `chrome_devtools` terbatasi aturan workspace-root host)*.
- [x] Verifikasi langsung di browser lintas peran memastikan **Mahasiswa**, **Staff TU Prodi/Jurusan/Keuangan**, **Dosen**, **Master Admin**, dan **Verifikasi Dokumen** publik berjalan bersih tanpa galat HTTP 403/404/500 tak terduga maupun error konsol JavaScript.
