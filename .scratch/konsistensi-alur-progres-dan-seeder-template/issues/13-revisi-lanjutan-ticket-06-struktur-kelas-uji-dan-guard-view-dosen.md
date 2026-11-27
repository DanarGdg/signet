# 13: Revisi Lanjutan Ticket 06 — Format Class Pengujian Dosen Timeline dan Guard Variabel Opsional View

**What to build:** Menyelesaikan persyaratan Ticket `06` / `10` agar `tests/Unit/DosenPerluTindakanTimelineTest.php` menggunakan struktur class `Tests\Unit\DosenPerluTindakanTimelineTest` dengan method `runAll()` sesuai runner unit test, serta menambahkan null-coalescing guard di `app/Views/dosen/perlu-tindakan/detail.php` untuk variabel pratinjau dan atribut opsional dokumen.

**Penanggung jawab asal:** Ticket 06 (`06-konsistensi-ui-alur-dosen.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] `app/Views/dosen/perlu-tindakan/detail.php` aman terhadap variabel pratinjau opsional (`$fileUrl ?? ''`, serta key opsional `$doc['prodi_name']`, `$doc['document_type']`, `$doc['subject']`, `$doc['check_note']`) tanpa PHP warning maupun `TypeError`.
- [x] `tests/Unit/DosenPerluTindakanTimelineTest.php` didefinisikan dengan `namespace Tests\Unit;` dan `class DosenPerluTindakanTimelineTest` berisi `public function runAll(): void` sehingga kompatibel dengan `bin/run-single-test.php` dan `bin/run-all-unit-tests.php`.
- [x] `php bin/run-single-test.php tests/Unit/DosenPerluTindakanTimelineTest.php` lulus dengan status `[OK]`.
