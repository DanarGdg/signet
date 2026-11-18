# 05: Pemulihan CSS Komponen Kunci pada Index Jenis Dokumen

**What to build:** Mengembalikan dan menerapkan penataan gaya CSS penuh pada halaman katalog jenis dokumen (`/staff/document-types`) untuk komponen System Locked Row (baris terkunci jenis bawaan sistem `Lainnya` di bawah tabel) dan kelompok Status Tab Pills di samping dropdown kategori sesuai Figma Frame `#277:1250`.

**Blocked by:** None

**Status:** closed

- [x] Menambahkan penataan gaya CSS untuk `.system-locked-row`:
  - Kontainer berlatar `#F8FAFC`, border `1px solid #E2E8F0`, border-radius `6px`, padding `14px 20px`, layout flex sejajar horizontal.
  - Ikon gembok abu-abu dengan lingkar pelindung, teks nama "Lainnya", badge "System Default", deskripsi jenis bawaan sistem, serta tag "TERKUNCI" di sisi kanan.
- [x] Menambahkan penataan gaya CSS untuk `.tab-status-group` dan `.tab-status-btn`:
  - Tata letak pil filter horizontal dengan border halus, status aktif berlatar `#E6F4F8` dan teks `#0C7D9E`.
  - Badge counter numerik pada setiap pil status (`Semua 8`, `Aktif 8`, `Nonaktif 1`).
- [x] Memastikan styling badge alur pada tabel (`.flow-direct-dosen-pill`, `.flow-step-pill`, `.template-mono-ver`, `.status-dot-badge`) tampil tajam dan rapi sesuai Figma Frame `#277:1371`.
