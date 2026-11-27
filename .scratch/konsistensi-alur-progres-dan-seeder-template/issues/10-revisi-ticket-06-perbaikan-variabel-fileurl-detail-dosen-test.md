# 10: Revisi Ticket 06 — Perbaikan Definisi Variabel `$fileUrl` pada Pengujian Detail Perlu Tindakan Dosen

**What to build:** Memperbaiki kegagalan fatal error `Undefined variable $fileUrl` saat `tests/Unit/DosenPerluTindakanTimelineTest.php` merender view detail **Perlu Tindakan** **Dosen**.

**Penanggung jawab asal:** Ticket 06 (`06-konsistensi-ui-alur-dosen.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] `tests/Unit/DosenPerluTindakanTimelineTest.php` mendefinisikan `$fileUrl` (dan view detail **Perlu Tindakan** **Dosen** aman terhadap variabel pratinjau opsional) sehingga tidak muncul PHP warning maupun `TypeError` pada `base_url()`.
- [x] Pengujian `DosenPerluTindakanTimelineTest` lulus 100% tanpa error.
