# 02: Harmonisasi Resolusi Kredensial Penandatanganan Dosen Tanpa Raw SQL

**What to build:** Menyelesaikan konflik logika fungsional pada pengendali tindakan Dosen dengan menolak injeksi raw SQL query inline dari cabang utama dan mempertahankan enkapsulasi logika melalui pemanggilan helper dan model domain Kredensial Penandatanganan. Memastikan alur tanda tangan digital Dosen tetap memvalidasi format 6 digit PIN angka sekaligus mendukung kompatibilitas hash kredensial seed pengujian lokal secara transparan tanpa mengekspos koneksi basis data mentah di controller.

**Blocked by:** None (can start immediately)

**Status:** done

## Acceptance Criteria

- [x] Konflik git pada pengendali tindakan Dosen pada blok aksi penandatanganan terselesaikan tanpa penanda konflik.
- [x] Injeksi raw query basis data inline dari cabang utama dieliminasi sepenuhnya dari method penandatanganan.
- [x] Resolusi kredensial didelegasikan secara terenkapsulasi ke helper controller dan model domain Kredensial Penandatanganan (`resolvePinForWorkflow`).
- [x] Validasi format PIN 6 digit angka tetap aktif dan menolak masukan tidak valid sebelum pemrosesan workflow.
- [x] Dosen dapat menandatangani dokumen secara sukses baik dengan kredensial hash PIN standar maupun hash kompatibilitas pengujian lokal.
